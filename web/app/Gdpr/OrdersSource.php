<?php

namespace App\Gdpr;

use App\Models\Order;
use BlazingSun\Gdpr\Contracts\DataSource;
use Illuminate\Database\Eloquent\Model;

/**
 * Selections the photographer's clients sent (GDPR export; config/gdpr.php). The client names and e-mails are data the
 * photographer controls, so they belong in the photographer's export and go with the account.
 */
class OrdersSource implements DataSource
{
    public function key(): string
    {
        return 'orders';
    }

    public function label(): string
    {
        return 'Client selections';
    }

    public function export(Model $user): iterable
    {
        return Order::with('gallery:id,name')
            ->whereIn('gallery_id', $user->galleries()->select('id'))
            ->orderBy('id')
            ->get()
            ->map(fn (Order $order) => [
                'gallery' => $order->gallery->name,
                'client_name' => $order->client_name,
                'client_email' => $order->client_email,
                'selected_pictures' => $order->selected_count,
                'created_at' => $order->created_at,
            ])->all();
    }

    public function erase(Model $user): void
    {
        // orders.gallery_id cascades when GalleriesSource deletes the galleries.
    }
}
