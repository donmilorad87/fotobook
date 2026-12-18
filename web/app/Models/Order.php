<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'gallery_id',
        'client_name',
        'client_email',
        'selected_picture_ids',
    ];

    protected $casts = [
        'selected_picture_ids' => 'array',
        'seen_at' => 'datetime',
    ];

    /**
     * The photographer opened or exported the order: it stops counting as new. The first time is kept.
     */
    public function markSeen(): void
    {
        if ($this->seen_at === null) {
            $this->forceFill(['seen_at' => now()])->save();
        }
    }

    /**
     * Get the gallery this order belongs to.
     */
    public function gallery(): BelongsTo
    {
        return $this->belongsTo(Gallery::class);
    }

    /**
     * Get the selected pictures as a collection.
     */
    public function getSelectedPicturesAttribute(): Collection
    {
        return Picture::whereIn('id', $this->selected_picture_ids ?? [])->get();
    }

    /**
     * Get the count of selected pictures.
     */
    public function getSelectedCountAttribute(): int
    {
        return count($this->selected_picture_ids ?? []);
    }

    /**
     * Get the photographer (gallery owner).
     */
    public function getPhotographerAttribute(): ?User
    {
        return $this->gallery?->user;
    }

    /**
     * Convert order to JSON export format for desktop app.
     * Includes local_gallery_id for automatic gallery matching.
     *
     * @param  Collection|null  $pictures  pictures already loaded for many orders at once (keyed by id), to save a query
     */
    public function toExportArray(?Collection $pictures = null): array
    {
        $pictures = $pictures === null
            ? $this->selectedPictures
            : $pictures->only($this->selected_picture_ids ?? [])->values();

        return [
            'order_id' => $this->id,
            'gallery_id' => $this->gallery_id,
            'local_gallery_id' => $this->gallery->local_gallery_id,
            'device_name' => $this->gallery->device_name,
            'gallery_name' => $this->gallery->name,
            'client_name' => $this->client_name,
            'client_email' => $this->client_email,
            'created_at' => $this->created_at->toIso8601String(),
            'selected_pictures' => $pictures->map(fn (Picture $p) => [
                'id' => $p->id,
                'filename' => $p->original_filename,
                'order_index' => $p->order_index,
            ])->toArray(),
        ];
    }

    /**
     * Export order as JSON string.
     */
    public function toExportJson(): string
    {
        return json_encode($this->toExportArray(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }
}
