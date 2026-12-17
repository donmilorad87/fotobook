<?php

namespace App\Gdpr;

use App\Models\Picture;
use BlazingSun\Gdpr\Contracts\DataSource;
use Illuminate\Database\Eloquent\Model;

/** Pictures in the photographer's galleries (GDPR export; config/gdpr.php). */
class PicturesSource implements DataSource
{
    public function key(): string
    {
        return 'pictures';
    }

    public function label(): string
    {
        return 'Pictures';
    }

    public function export(Model $user): iterable
    {
        return Picture::with('gallery:id,name')
            ->whereIn('gallery_id', $user->galleries()->select('id'))
            ->orderBy('gallery_id')->orderBy('order_index')
            ->get()
            ->map(fn (Picture $picture) => [
                'gallery' => $picture->gallery->name,
                'original_filename' => $picture->original_filename,
                'google_drive_url' => $picture->google_drive_url,
                'created_at' => $picture->created_at,
            ])->all();
    }

    public function erase(Model $user): void
    {
        // pictures.gallery_id cascades when GalleriesSource deletes the galleries.
    }
}
