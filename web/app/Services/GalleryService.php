<?php

namespace App\Services;

use App\Models\Gallery;
use App\Models\User;

class GalleryService
{
    /**
     * Delete a gallery from database AND Google Drive.
     * The Flutter app will sync and remove local copies when it detects
     * the gallery no longer exists on the server.
     *
     * Returns array of invalidated image IDs for frontend cache invalidation.
     *
     * @param  User  $user  The gallery owner (for Google Drive access)
     * @return array List of invalidated image IDs
     */
    public function deleteGallery(Gallery $gallery, User $user): array
    {
        // Invalidate Redis cache for all images before deletion
        $imageCacheService = new ImageCacheService;
        $invalidatedIds = $imageCacheService->invalidateGalleryCache($gallery);

        // Delete folder from Google Drive (includes all files)
        if ($gallery->google_drive_folder_id !== null && $user->isGoogleConnected()) {
            try {
                $driveService = new GoogleDriveService($user);
                $driveService->deleteFolder($gallery->google_drive_folder_id);
            } catch (\Exception $e) {
                // Log error but continue with local deletion
                \Log::warning('Failed to delete Google Drive folder: '.$e->getMessage());
            }
        }

        // Delete from database (cascades to pictures and orders)
        $gallery->delete();

        return $invalidatedIds;
    }
}
