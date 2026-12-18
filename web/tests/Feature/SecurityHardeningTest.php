<?php

namespace Tests\Feature;

use App\Models\Gallery;
use App\Models\Order;
use App\Models\Picture;
use App\Models\User;
use App\Services\GoogleDriveService;
use App\Services\ImageUploadHandler;
use App\Services\StripeService;
use Google\Service\Drive\DriveFile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Mockery\MockInterface;
use Stripe\ApiRequestor;
use Stripe\HttpClient\ClientInterface;
use Stripe\HttpClient\CurlClient;
use Tests\TestCase;

/**
 * Fixes from the 2026-12-18 audit: payments, free-plan limits, login rate limits, uploads, unbounded input.
 */
class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        ApiRequestor::setHttpClient(CurlClient::instance());
        parent::tearDown();
    }

    private function photographer(array $attributes = []): User
    {
        return User::factory()->create(['google_access_token' => 'token', 'google_token_expires_at' => now()->addDay()] + $attributes);
    }

    private function fakeStripeSession(array $session): void
    {
        config(['subscription.stripe.secret' => 'sk_test_fake']);
        $body = ['id' => 'cs_1', 'object' => 'checkout.session', 'payment_status' => 'paid', 'customer' => 'cus_1', 'payment_intent' => 'pi_1', 'amount_total' => 500] + $session;
        ApiRequestor::setHttpClient(new class($body) implements ClientInterface
        {
            public function __construct(private array $body) {}

            public function request($method, $absUrl, $headers, $params, $hasFile, $apiMode = 'v1', $maxNetworkRetries = null)
            {
                return [json_encode($this->body), 200, []];
            }
        });
    }

    public function test_the_plan_comes_from_the_paid_checkout_not_from_the_success_url(): void
    {
        $user = User::factory()->create();
        $this->fakeStripeSession(['metadata' => ['user_id' => (string) $user->id, 'plan' => 'monthly']]);

        $this->assertTrue((new StripeService)->extendSubscriptionFromCheckout('cs_1', $user));

        $user->refresh();
        $this->assertSame('monthly', $user->subscription_tier);
        $this->assertTrue($user->subscription_ends_at->lessThan(now()->addDays(31)), 'a monthly payment must not buy a year');
    }

    public function test_a_checkout_paid_by_someone_else_does_not_extend_my_subscription(): void
    {
        $payer = User::factory()->create();
        $other = User::factory()->create();
        $this->fakeStripeSession(['metadata' => ['user_id' => (string) $payer->id, 'plan' => 'yearly']]);

        $this->assertFalse((new StripeService)->extendSubscriptionFromCheckout('cs_1', $other));
        $this->assertNull($other->fresh()->subscription_ends_at);
    }

    public function test_uploads_stop_at_the_free_plan_picture_limit_whatever_total_the_app_declares(): void
    {
        config(['subscription.payments_enabled' => true, 'subscription.limits.free' => ['max_galleries' => 10, 'max_pictures_per_gallery' => 1]]);
        $user = $this->photographer(['subscription_tier' => 'free']);
        $gallery = Gallery::create(['user_id' => $user->id, 'name' => 'Full', 'google_drive_folder_id' => 'folder']);
        Picture::create(['gallery_id' => $gallery->id, 'original_filename' => 'a.jpg', 'google_drive_url' => 'u', 'google_drive_file_id' => 'f']);
        $this->mock(ImageUploadHandler::class, fn (MockInterface $mock) => $mock->shouldNotReceive('handle'));

        $this->withToken($user->generateApiToken())->post("/api/galleries/{$gallery->id}/images", [
            'image' => UploadedFile::fake()->image('b.jpg', 10, 10),
            'total_images' => 1,
            'image_index' => 1,
        ])->assertStatus(403)->assertJsonPath('limit_type', 'picture_count');
    }

    public function test_drive_upload_never_reads_a_server_file_named_by_the_data(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'fb');
        file_put_contents($path, 'SERVER SECRET');
        $drive = new GoogleDriveService($this->photographer());
        $sent = null;
        $files = \Mockery::mock();
        $files->shouldReceive('create')->once()->andReturnUsing(function ($meta, $params) use (&$sent) {
            $sent = $params['data'];

            return new DriveFile(['id' => 'file1']);
        });
        $permissions = \Mockery::mock();
        $permissions->shouldReceive('create');
        $service = (new \ReflectionProperty($drive, 'driveService'))->getValue($drive);
        $service->files = $files;
        $service->permissions = $permissions;

        $drive->uploadFile($path, 'a.jpg');
        unlink($path);

        $this->assertNotSame('SERVER SECRET', $sent);
    }

    public function test_checking_the_google_token_does_not_move_its_expiry(): void
    {
        $user = $this->photographer();
        $expiresAt = $user->google_token_expires_at->copy();

        $this->assertFalse($user->isGoogleTokenExpired());
        $user->isGoogleTokenExpired();

        $this->assertEquals($expiresAt, $user->google_token_expires_at);
    }

    public function test_login_is_rate_limited_per_email(): void
    {
        $user = User::factory()->create();
        for ($i = 0; $i < 10; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'wrong']);
        }

        $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])->assertStatus(429);
        $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => 'wrong'])->assertStatus(429);
    }

    public function test_registering_does_not_use_up_the_forgot_password_limit(): void
    {
        // Anonymous throttle:5,1 limiters share one counter per IP; register has its own named limiter.
        for ($i = 0; $i < 6; $i++) {
            $this->post('/register', []);
        }

        $this->post('/register', [])->assertStatus(429);
        $this->post('/forgot-password', ['email' => 'nobody@example.test'])->assertStatus(302);
    }

    public function test_a_selection_runs_a_fixed_number_of_queries_however_many_pictures_are_sent(): void
    {
        $gallery = Gallery::create(['user_id' => User::factory()->create()->id, 'name' => 'G']);
        $ids = [];
        for ($i = 0; $i < 30; $i++) {
            $ids[] = Picture::create(['gallery_id' => $gallery->id, 'original_filename' => "{$i}.jpg", 'google_drive_url' => 'u', 'google_drive_file_id' => "f{$i}"])->id;
        }

        DB::enableQueryLog();
        $this->postJson("/gallery/{$gallery->slug}/order", ['client_name' => 'C', 'client_email' => 'c@example.com', 'selected_picture_ids' => $ids])->assertOk();
        $this->assertLessThan(15, count(DB::getQueryLog()));
        $this->assertSame(1, Order::count());
    }

    public function test_a_selection_longer_than_the_gallery_is_refused(): void
    {
        $gallery = Gallery::create(['user_id' => User::factory()->create()->id, 'name' => 'G']);
        $id = Picture::create(['gallery_id' => $gallery->id, 'original_filename' => 'a.jpg', 'google_drive_url' => 'u', 'google_drive_file_id' => 'f'])->id;

        $this->postJson("/gallery/{$gallery->slug}/order", ['client_name' => 'C', 'client_email' => 'c@example.com', 'selected_picture_ids' => [$id, $id]])
            ->assertStatus(422);
        $this->assertSame(0, Order::count());
    }

    public function test_a_webhook_without_a_signature_is_refused_not_a_server_error(): void
    {
        config(['subscription.payments_enabled' => true]);

        $this->post('/stripe/webhook', [])->assertStatus(400);
    }

    public function test_the_api_order_list_loads_pictures_in_one_query(): void
    {
        $user = $this->photographer();
        $gallery = Gallery::create(['user_id' => $user->id, 'name' => 'G']);
        $picture = Picture::create(['gallery_id' => $gallery->id, 'original_filename' => 'a.jpg', 'google_drive_url' => 'u', 'google_drive_file_id' => 'f']);
        for ($i = 0; $i < 10; $i++) {
            Order::create(['gallery_id' => $gallery->id, 'client_name' => 'C', 'client_email' => 'c@example.com', 'selected_picture_ids' => [$picture->id]]);
        }
        $token = $user->generateApiToken();

        DB::enableQueryLog();
        $orders = $this->withToken($token)->getJson('/api/orders')->assertOk()->json('orders');

        $this->assertCount(10, $orders);
        $this->assertSame('a.jpg', $orders[0]['selected_pictures'][0]['filename']);
        $this->assertLessThan(8, count(DB::getQueryLog()));
    }
}
