<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SubscriptionController extends Controller
{
    /**
     * Get current subscription status for authenticated user.
     * Used by Flutter desktop app to check limits.
     */
    public function status(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'subscription' => [
                'tier' => $user->subscription_tier ?? 'free',
                'is_active' => $user->hasActiveSubscription(),
                'ends_at' => $user->subscription_ends_at?->toIso8601String(),
            ],
            'limits' => [
                'max_galleries' => $user->getSubscriptionLimits()['max_galleries'],
                'max_pictures_per_gallery' => $user->getSubscriptionLimits()['max_pictures_per_gallery'],
            ],
            'usage' => [
                'gallery_count' => $user->galleries()->count(),
                'remaining_galleries' => $user->getRemainingGalleries(),
            ],
            'can_create_gallery' => $user->canCreateGallery(),
        ]);
    }
}
