<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\GoogleTokenExpiredException;
use App\Http\Controllers\Controller;
use App\Models\Gallery;
use App\Models\Picture;
use App\Services\GoogleDriveService;
use App\Services\ImageUploadHandler;
use App\Services\RabbitMQService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class GalleryController extends Controller
{
    /**
     * Get all galleries for the authenticated user.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $galleries = $user->galleries()
            ->select(['id', 'name', 'slug', 'google_drive_folder_id', 'local_gallery_id', 'device_name', 'created_at'])
            ->withCount('pictures')
            ->get();

        return response()->json([
            'galleries' => $galleries->map(fn ($g) => [
                'id' => $g->id,
                'name' => $g->name,
                'slug' => $g->slug,
                'google_drive_folder_id' => $g->google_drive_folder_id,
                'local_gallery_id' => $g->local_gallery_id,
                'device_name' => $g->device_name,
                'picture_count' => $g->pictures_count,
                'created_at' => $g->created_at->toIso8601String(),
            ])->toArray(),
        ]);
    }

    /**
     * Create a new gallery (without images).
     * Returns gallery_id and folder_id for subsequent image uploads.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'total_images' => ['required', 'integer', 'min:1'],
            'local_gallery_id' => ['nullable', 'integer'],
            'device_name' => ['nullable', 'string', 'max:255'],
        ]);

        $user = $request->user();

        // Check gallery limit for free tier
        if (! $user->canCreateGallery()) {
            $limits = $user->getSubscriptionLimits();

            return response()->json([
                'error' => 'Gallery limit reached',
                'message' => "You have reached the maximum of {$limits['max_galleries']} galleries on the free plan. Upgrade to create unlimited galleries.",
                'limit_type' => 'gallery_count',
                'current_count' => $user->galleries()->count(),
                'max_allowed' => $limits['max_galleries'],
            ], 403);
        }

        // Check picture count limit for this gallery
        if (! $user->canCreateGalleryWithPictures($validated['total_images'])) {
            $limits = $user->getSubscriptionLimits();

            return response()->json([
                'error' => 'Picture limit exceeded',
                'message' => "Free plan allows maximum {$limits['max_pictures_per_gallery']} pictures per gallery. Upgrade for unlimited pictures.",
                'limit_type' => 'picture_count',
                'requested_count' => $validated['total_images'],
                'max_allowed' => $limits['max_pictures_per_gallery'],
            ], 403);
        }

        try {
            // Create gallery record
            $gallery = Gallery::create([
                'user_id' => $user->id,
                'name' => $validated['name'],
                'local_gallery_id' => $validated['local_gallery_id'] ?? null,
                'device_name' => $validated['device_name'] ?? null,
            ]);

            // Create Google Drive folder
            $driveService = new GoogleDriveService($user);
            $folderId = $driveService->createGalleryFolder($gallery->name);

            $gallery->update(['google_drive_folder_id' => $folderId]);

            return response()->json([
                'gallery_id' => $gallery->id,
                'folder_id' => $folderId,
                'slug' => $gallery->slug,
                'local_gallery_id' => $gallery->local_gallery_id,
                'total_images' => $validated['total_images'],
                'uploaded' => 0,
            ], 201);

        } catch (GoogleTokenExpiredException $e) {
            // Google OAuth tokens expired - user needs to reconnect on web
            // Delete the gallery we just created since we can't complete the upload
            if (isset($gallery)) {
                $gallery->delete();
            }

            return response()->json([
                'error' => 'google_token_expired',
                'message' => $e->getMessage(),
                'action' => 'reconnect_google',
            ], 401);

        } catch (\Exception $e) {
            Log::error('Gallery creation failed', ['user_id' => $user->id, 'error' => $e->getMessage()]);

            // Clean up gallery if it was created
            if (isset($gallery)) {
                $gallery->delete();
            }

            return response()->json([
                'error' => 'Failed to create gallery',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Upload a single image to an existing gallery.
     * Goes through RabbitMQ when RABBITMQ_ENABLED is on, otherwise uploads inside this request.
     * Returns progress information.
     */
    public function uploadImage(Request $request, Gallery $gallery): JsonResponse
    {
        $user = $request->user();

        // Verify ownership
        if ($gallery->user_id !== $user->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'image' => ['required', 'file', 'image', 'max:20480'],
            'total_images' => ['required', 'integer', 'min:1'],
            'image_index' => ['required', 'integer', 'min:0'],
        ]);

        // total_images is only what the app declares: count what is really stored.
        if (! $user->canCreateGalleryWithPictures($gallery->pictures()->count() + 1)) {
            return response()->json([
                'error' => 'Picture limit exceeded',
                'message' => 'Your plan does not allow more pictures in this gallery. Upgrade for unlimited pictures.',
                'limit_type' => 'picture_count',
                'max_allowed' => $user->getSubscriptionLimits()['max_pictures_per_gallery'],
            ], 403);
        }

        try {
            $file = $request->file('image');
            $filename = $file->getClientOriginalName();
            $fileData = base64_encode($file->get());

            $payload = [
                'user_id' => $user->id,
                'gallery_id' => $gallery->id,
                'filename' => $filename,
                'file_data' => $fileData,
                'folder_id' => $gallery->google_drive_folder_id,
                'image_index' => $validated['image_index'],
            ];

            $result = config('features.rabbitmq')
                ? app(RabbitMQService::class)->rpcImageUpload($payload)
                : app(ImageUploadHandler::class)->handle($payload);

            if ($result === null) {
                return response()->json([
                    'error' => 'Upload timeout',
                    'message' => 'Image upload request timed out',
                ], 504);
            }

            if (! ($result['success'] ?? false)) {
                return response()->json([
                    'error' => 'Failed to upload image',
                    'message' => $result['error'] ?? 'Unknown error',
                ], 500);
            }

            $uploaded = $gallery->pictures()->count();
            $total = $validated['total_images'];

            return response()->json([
                'success' => true,
                'picture_id' => $result['picture_id'],
                'filename' => $filename,
                'uploaded' => $uploaded,
                'total' => $total,
                'progress' => "{$uploaded} of {$total}",
                'completed' => $uploaded >= $total,
            ]);

        } catch (\Exception $e) {
            Log::error('Image upload failed', ['gallery_id' => $gallery->id, 'error' => $e->getMessage()]);

            return response()->json([
                'error' => 'Failed to upload image',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Finalize gallery upload and get full gallery info.
     */
    public function finalize(Request $request, Gallery $gallery): JsonResponse
    {
        $user = $request->user();

        if ($gallery->user_id !== $user->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $gallery->load('pictures');

        return response()->json([
            'gallery_id' => $gallery->id,
            'slug' => $gallery->slug,
            'local_gallery_id' => $gallery->local_gallery_id,
            'public_url' => $gallery->public_url,
            'picture_count' => $gallery->pictures->count(),
            'pictures' => $gallery->pictures->map(fn ($p) => [
                'id' => $p->id,
                'filename' => $p->original_filename,
            ])->toArray(),
        ]);
    }
}
