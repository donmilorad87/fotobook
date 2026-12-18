<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Picture;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    /**
     * List orders for the authenticated user's galleries.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $orders = Order::whereHas('gallery', function ($query) use ($user) {
            $query->where('user_id', $user->id);
        })
            ->with('gallery')
            ->latest()
            ->get();

        $pictures = Picture::whereIn('id', $orders->pluck('selected_picture_ids')->flatten()->unique())->get()->keyBy('id');

        return response()->json([
            'orders' => $orders->map(fn (Order $order) => $order->toExportArray($pictures))->toArray(),
        ]);
    }
}
