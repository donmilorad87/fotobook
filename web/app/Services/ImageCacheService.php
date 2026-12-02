<?php

namespace App\Services;

use App\Models\Gallery;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Cache of pictures fetched from Google Drive, kept in Redis.
 *
 * With REDIS_ENABLED=false nothing is cached and Redis is never contacted. A Redis failure is logged
 * and treated as a cache miss: pictures are then simply fetched from Google Drive again.
 */
class ImageCacheService
{
    private const ONE_YEAR_SECONDS = 31536000;

    /**
     * Get a cached picture, or null when it is not cached (or caching is off).
     */
    public function get(string $fileId): ?array
    {
        $cached = $this->withStore(fn (Repository $store) => $store->get($this->key($fileId)));

        return is_array($cached) ? $cached : null;
    }

    /**
     * Cache a fetched picture.
     */
    public function put(string $fileId, array $imageData): void
    {
        $this->withStore(fn (Repository $store) => $store->put($this->key($fileId), $imageData, self::ONE_YEAR_SECONDS));
    }

    /**
     * Invalidate Redis cache for all images in a gallery.
     * Returns array of invalidated image IDs for frontend cache invalidation.
     */
    public function invalidateGalleryCache(Gallery $gallery): array
    {
        $imageIds = [];

        $gallery->loadMissing('pictures');

        foreach ($gallery->pictures as $picture) {
            $fileId = $picture->file_id;

            if ($fileId === null) {
                continue;
            }

            $imageIds[] = $fileId;
        }

        $this->invalidateMultipleImageCache($imageIds);

        return $imageIds;
    }

    /**
     * Invalidate Redis cache for a single image.
     */
    public function invalidateImageCache(string $fileId): void
    {
        $this->withStore(fn (Repository $store) => $store->forget($this->key($fileId)));
    }

    /**
     * Invalidate Redis cache for multiple images.
     */
    public function invalidateMultipleImageCache(array $fileIds): void
    {
        $this->withStore(function (Repository $store) use ($fileIds): void {
            foreach ($fileIds as $fileId) {
                $store->forget($this->key((string) $fileId));
            }
        });
    }

    private function key(string $fileId): string
    {
        return "gdrive_image_{$fileId}";
    }

    /**
     * Run a cache operation on the Redis store. Returns null when Redis is switched off or unreachable.
     */
    private function withStore(callable $operation): mixed
    {
        if (! config('features.redis')) {
            return null;
        }

        try {
            return $operation(Cache::store('redis'));
        } catch (Throwable $exception) {
            Log::warning('Redis picture cache is unavailable', ['error' => $exception->getMessage()]);

            return null;
        }
    }
}
