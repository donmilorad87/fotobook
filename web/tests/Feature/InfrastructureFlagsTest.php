<?php

namespace Tests\Feature;

use App\Models\Gallery;
use App\Models\User;
use App\Services\ImageCacheService;
use App\Services\ImageUploadHandler;
use App\Services\RabbitMQService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Mockery\MockInterface;
use Tests\TestCase;

/**
 * REDIS_ENABLED and RABBITMQ_ENABLED: the app must work with either service switched off.
 */
class InfrastructureFlagsTest extends TestCase
{
    use RefreshDatabase;

    private const IMAGE_DATA = ['body' => 'aW1hZ2U=', 'content_type' => 'image/jpeg', 'success' => true];

    /**
     * @return array{0: Gallery, 1: string} gallery and the owner's API token
     */
    private function galleryWithToken(): array
    {
        $user = User::factory()->create(['google_access_token' => 'test-token', 'google_token_expires_at' => now()->addHour()]);
        $gallery = Gallery::create(['user_id' => $user->id, 'name' => 'Wedding', 'google_drive_folder_id' => 'folder-1']);

        return [$gallery, $user->generateApiToken()];
    }

    private function uploadOneImage(Gallery $gallery, string $token)
    {
        return $this->withToken($token)->post("/api/galleries/{$gallery->id}/images", [
            'image' => UploadedFile::fake()->image('IMG_001.jpg', 20, 20),
            'total_images' => 1,
            'image_index' => 0,
        ], ['Accept' => 'application/json']);
    }

    public function test_without_rabbitmq_an_image_is_uploaded_directly(): void
    {
        config(['features.rabbitmq' => false]);
        [$gallery, $token] = $this->galleryWithToken();

        $this->mock(RabbitMQService::class, fn (MockInterface $mock) => $mock->shouldNotReceive('rpcImageUpload'));
        $this->mock(ImageUploadHandler::class, function (MockInterface $mock) use ($gallery): void {
            $mock->shouldReceive('handle')->once()
                ->withArgs(fn (array $payload) => $payload['gallery_id'] === $gallery->id
                    && $payload['filename'] === 'IMG_001.jpg'
                    && $payload['folder_id'] === 'folder-1'
                    && base64_decode($payload['file_data'], true) !== false)
                ->andReturn(['success' => true, 'picture_id' => 7, 'filename' => 'IMG_001.jpg']);
        });

        $this->uploadOneImage($gallery, $token)->assertOk()->assertJsonPath('picture_id', 7);
    }

    public function test_with_rabbitmq_an_image_goes_through_the_queue(): void
    {
        config(['features.rabbitmq' => true]);
        [$gallery, $token] = $this->galleryWithToken();

        $this->mock(ImageUploadHandler::class, fn (MockInterface $mock) => $mock->shouldNotReceive('handle'));
        $this->mock(RabbitMQService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('rpcImageUpload')->once()
                ->andReturn(['success' => true, 'picture_id' => 9, 'filename' => 'IMG_001.jpg']);
        });

        $this->uploadOneImage($gallery, $token)->assertOk()->assertJsonPath('picture_id', 9);
    }

    public function test_direct_upload_failure_is_reported(): void
    {
        config(['features.rabbitmq' => false]);
        [$gallery, $token] = $this->galleryWithToken();

        $this->mock(ImageUploadHandler::class, fn (MockInterface $mock) => $mock->shouldReceive('handle')->once()
            ->andReturn(['success' => false, 'error' => 'Google Drive said no']));

        $this->uploadOneImage($gallery, $token)->assertStatus(500)->assertJsonPath('message', 'Google Drive said no');
    }

    public function test_workers_do_not_start_without_rabbitmq(): void
    {
        config(['features.rabbitmq' => false]);
        $this->mock(RabbitMQService::class, function (MockInterface $mock): void {
            $mock->shouldNotReceive('consumeImageUploadQueue');
            $mock->shouldNotReceive('consumeImageFetchQueue');
        });

        $this->artisan('rabbitmq:upload-worker')->expectsOutputToContain('RABBITMQ_ENABLED')->assertSuccessful();
        $this->artisan('rabbitmq:image-worker')->expectsOutputToContain('RABBITMQ_ENABLED')->assertSuccessful();
    }

    public function test_without_redis_pictures_are_not_cached_and_redis_is_never_touched(): void
    {
        config(['features.redis' => false]);
        Cache::shouldReceive('store')->never();
        $cache = new ImageCacheService;

        $cache->put('file-1', self::IMAGE_DATA);

        $this->assertNull($cache->get('file-1'));
        $cache->invalidateImageCache('file-1');
        $cache->invalidateMultipleImageCache(['file-1', 'file-2']);
    }

    public function test_with_redis_pictures_are_cached_in_the_redis_store(): void
    {
        // No Redis server in tests: back the "redis" store with memory to observe what is written to it.
        config(['features.redis' => true, 'cache.stores.redis' => ['driver' => 'array']]);
        $cache = new ImageCacheService;

        $this->assertNull($cache->get('file-1'));
        $cache->put('file-1', self::IMAGE_DATA);

        $this->assertSame(self::IMAGE_DATA, $cache->get('file-1'));
        $this->assertSame(self::IMAGE_DATA, Cache::store('redis')->get('gdrive_image_file-1'));
        $this->assertNull(Cache::get('gdrive_image_file-1'), 'pictures must not land in the default cache store');

        $cache->invalidateImageCache('file-1');
        $this->assertNull($cache->get('file-1'));
    }

    public function test_an_unreachable_redis_is_treated_as_a_cache_miss(): void
    {
        config(['features.redis' => true, 'database.redis.cache.host' => '127.0.0.1', 'database.redis.cache.port' => 1, 'database.redis.cache.timeout' => 1]);
        $cache = new ImageCacheService;

        $cache->put('file-1', self::IMAGE_DATA);

        $this->assertNull($cache->get('file-1'));
        $cache->invalidateImageCache('file-1');
    }
}
