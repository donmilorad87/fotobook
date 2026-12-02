<?php

namespace Tests\Unit;

use App\Models\Gallery;
use App\Models\Order;
use App\Models\Picture;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GalleryOrderTest extends TestCase
{
    use RefreshDatabase;

    private function gallery(string $name = 'Wedding 2024'): Gallery
    {
        return Gallery::create(['user_id' => User::factory()->create()->id, 'name' => $name, 'local_gallery_id' => 7]);
    }

    public function test_slug_is_the_name_plus_a_random_suffix_and_is_unique(): void
    {
        $first = $this->gallery();
        $second = $this->gallery();

        $this->assertMatchesRegularExpression('/^wedding-2024-[A-Za-z0-9]{8}$/', $first->slug);
        $this->assertNotSame($first->slug, $second->slug);
    }

    public function test_an_explicit_slug_is_kept(): void
    {
        $gallery = Gallery::create(['user_id' => User::factory()->create()->id, 'name' => 'Any', 'slug' => 'my-own-slug']);

        $this->assertSame('my-own-slug', $gallery->slug);
    }

    public function test_order_export_lists_only_the_selected_pictures_by_original_filename(): void
    {
        $gallery = $this->gallery();
        $picture = fn (string $filename, int $index) => Picture::create([
            'gallery_id' => $gallery->id, 'original_filename' => $filename,
            'google_drive_url' => 'https://example.com/'.$filename, 'google_drive_file_id' => 'file-'.$index, 'order_index' => $index,
        ]);
        $first = $picture('IMG_001.jpg', 0);
        $picture('IMG_002.jpg', 1);
        $third = $picture('IMG 042 (final).JPG', 2);

        $order = Order::create([
            'gallery_id' => $gallery->id, 'client_name' => 'Jane Smith', 'client_email' => 'jane@example.com',
            'selected_picture_ids' => [$first->id, $third->id],
        ]);
        $export = $order->toExportArray();

        $this->assertSame(2, $order->selected_count);
        $this->assertSame(['IMG_001.jpg', 'IMG 042 (final).JPG'], array_column($export['selected_pictures'], 'filename'));
        $this->assertSame('Wedding 2024', $export['gallery_name']);
        $this->assertSame(7, $export['local_gallery_id']);
        $this->assertSame($gallery->id, $export['gallery_id']);
        $this->assertNull($export['device_name']);
        $this->assertSame('Jane Smith', $export['client_name']);
        $this->assertSame($export, json_decode($order->toExportJson(), true));
    }

    public function test_order_export_names_the_computer_the_gallery_was_uploaded_from(): void
    {
        $gallery = Gallery::create(['user_id' => User::factory()->create()->id, 'name' => 'Any', 'device_name' => 'studio-pc']);
        $order = Order::create(['gallery_id' => $gallery->id, 'client_name' => 'A', 'client_email' => 'a@example.com', 'selected_picture_ids' => []]);

        $this->assertSame('studio-pc', $order->toExportArray()['device_name']);
    }

    public function test_order_without_selection_exports_an_empty_list(): void
    {
        $order = Order::create(['gallery_id' => $this->gallery()->id, 'client_name' => 'A', 'client_email' => 'a@example.com', 'selected_picture_ids' => []]);

        $this->assertSame(0, $order->selected_count);
        $this->assertSame([], $order->toExportArray()['selected_pictures']);
    }
}
