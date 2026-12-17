<?php

namespace App\Gdpr;

use App\Models\Gallery;
use App\Models\Picture;
use App\Models\User;
use App\Services\GoogleDriveService;
use App\Services\ImageCacheService;
use BlazingSun\Gdpr\Contracts\DataSource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * The photographer's galleries (GDPR export + erasure; config/gdpr.php). Erasing deletes the rows (pictures and orders
 * cascade); after the erase transaction commits it clears the Redis picture cache, deletes the galleries' Google Drive
 * folders and revokes Fotobook's access to the Google account, in that order.
 */
class GalleriesSource implements DataSource
{
    public function key(): string
    {
        return 'galleries';
    }

    public function label(): string
    {
        return 'Galleries';
    }

    public function export(Model $user): iterable
    {
        return $user->galleries()->orderBy('id')->get()->map(fn (Gallery $gallery) => [
            'name' => $gallery->name,
            'public_url' => $gallery->public_url,
            'google_drive_folder_id' => $gallery->google_drive_folder_id,
            'device_name' => $gallery->device_name,
            'created_at' => $gallery->created_at,
        ])->all();
    }

    public function erase(Model $user): void
    {
        $folderIds = $user->galleries()->whereNotNull('google_drive_folder_id')->pluck('google_drive_folder_id')->all();
        $fileIds = Picture::whereIn('gallery_id', $user->galleries()->select('id'))->get()->map->file_id->filter()->values()->all();

        $user->galleries()->delete();

        DB::afterCommit(fn () => $this->cleanUpOutside($user, $folderIds, $fileIds));
    }

    /** Runs after commit: the rows are gone, so a failure here is logged and the remaining steps still run. */
    private function cleanUpOutside(User $user, array $folderIds, array $fileIds): void
    {
        $this->attempt('clear the Redis picture cache', $user, fn () => app(ImageCacheService::class)->invalidateMultipleImageCache($fileIds));
        if (! $user->isGoogleConnected()) {
            return;
        }
        $drive = $this->attempt('connect to Google Drive', $user, fn () => app(GoogleDriveService::class, ['user' => $user]));
        if ($drive === null) {
            return;
        }
        foreach ($folderIds as $folderId) {
            $this->attempt('delete a Google Drive folder', $user, fn () => $drive->deleteFolder($folderId));
        }
        if ($this->attempt('revoke Google access', $user, fn () => $drive->revokeAccess()) === false) {
            Log::warning('GDPR erasure: Google refused to revoke access', ['user_id' => $user->getKey()]);
        }
    }

    private function attempt(string $step, User $user, callable $operation): mixed
    {
        try {
            return $operation();
        } catch (Throwable $exception) {
            Log::warning("GDPR erasure: could not {$step}", ['user_id' => $user->getKey(), 'error' => $exception->getMessage()]);

            return null;
        }
    }
}
