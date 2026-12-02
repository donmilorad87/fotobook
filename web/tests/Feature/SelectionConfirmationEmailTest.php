<?php

namespace Tests\Feature;

use App\Mail\SelectionSubmitted;
use App\Models\Gallery;
use App\Models\Order;
use App\Models\Picture;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SelectionConfirmationEmailTest extends TestCase
{
    use RefreshDatabase;

    private function gallery(): Gallery
    {
        return Gallery::create(['user_id' => User::factory()->create()->id, 'name' => 'Wedding 2024']);
    }

    private function picture(Gallery $gallery, string $filename, int $index): Picture
    {
        return Picture::create([
            'gallery_id' => $gallery->id,
            'original_filename' => $filename,
            'google_drive_url' => 'https://drive.example/'.$filename,
            'google_drive_file_id' => 'file-'.$index,
            'order_index' => $index,
        ]);
    }

    /** @param list<int> $pictureIds */
    private function submit(Gallery $gallery, array $pictureIds, string $email = 'jane@example.com')
    {
        return $this->postJson("/gallery/{$gallery->slug}/order", [
            'client_name' => 'Jane Smith',
            'client_email' => $email,
            'selected_picture_ids' => $pictureIds,
        ]);
    }

    public function test_client_receives_an_email_with_the_count_and_the_full_order(): void
    {
        Mail::fake();
        $gallery = $this->gallery();
        $second = $this->picture($gallery, 'IMG_042.jpg', 1);
        $first = $this->picture($gallery, 'IMG_001.jpg', 0);
        $this->picture($gallery, 'IMG_099_not_selected.jpg', 2);

        $this->submit($gallery, [$second->id, $first->id])
            ->assertOk()
            ->assertJson(['email_sent' => true]);

        Mail::assertSent(SelectionSubmitted::class, function (SelectionSubmitted $mail) {
            $mail->assertHasTo('jane@example.com');
            $mail->assertHasSubject('Your selection was submitted on '.config('app.name').': Wedding 2024');
            $mail->assertSeeInHtml('Your selection was submitted on '.config('app.name'));
            // A small preview of every selected picture, straight from Google Drive.
            $mail->assertSeeInHtml('src="https://lh3.googleusercontent.com/d/file-0=w160-h160-c"', false);
            $mail->assertSeeInHtml('src="https://lh3.googleusercontent.com/d/file-1=w160-h160-c"', false);
            $mail->assertDontSeeInHtml('file-2=');
            $mail->assertSeeInHtml('Jane Smith');
            $mail->assertSeeInHtml('2 pictures');
            // The full order, in gallery order, without the pictures that were not selected.
            $mail->assertSeeInOrderInHtml(['IMG_001.jpg', 'IMG_042.jpg']);
            $mail->assertDontSeeInHtml('IMG_099_not_selected.jpg');

            return true;
        });
    }

    public function test_one_picture_is_not_written_as_plural(): void
    {
        $gallery = $this->gallery();
        $picture = $this->picture($gallery, 'IMG_001.jpg', 0);
        $order = Order::create([
            'gallery_id' => $gallery->id,
            'client_name' => 'Jane',
            'client_email' => 'jane@example.com',
            'selected_picture_ids' => [$picture->id],
        ]);

        (new SelectionSubmitted($order))->assertSeeInHtml('1 picture')->assertDontSeeInHtml('1 pictures');
    }

    public function test_names_are_escaped_in_the_email(): void
    {
        $gallery = $this->gallery();
        $picture = $this->picture($gallery, '<b>x</b>.jpg', 0);
        $order = Order::create([
            'gallery_id' => $gallery->id,
            'client_name' => '<script>alert(1)</script>',
            'client_email' => 'jane@example.com',
            'selected_picture_ids' => [$picture->id],
        ]);

        $html = (new SelectionSubmitted($order))->render();

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringNotContainsString('<b>x</b>', $html);
    }

    public function test_order_is_kept_when_the_email_cannot_be_sent(): void
    {
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('SMTP down'));
        $gallery = $this->gallery();
        $picture = $this->picture($gallery, 'IMG_001.jpg', 0);

        $this->submit($gallery, [$picture->id])
            ->assertOk()
            ->assertJson(['email_sent' => false]);

        $this->assertSame(1, Order::count());
    }

    public function test_no_email_for_a_rejected_selection(): void
    {
        Mail::fake();
        $gallery = $this->gallery();
        $foreign = $this->picture($this->gallery(), 'other.jpg', 0);

        $this->submit($gallery, [$foreign->id])->assertStatus(422);
        $this->submit($gallery, [], 'not-an-email')->assertStatus(422);

        Mail::assertNothingSent();
        $this->assertSame(0, Order::count());
    }

    public function test_submitting_is_rate_limited(): void
    {
        Mail::fake();
        $gallery = $this->gallery();
        $picture = $this->picture($gallery, 'IMG_001.jpg', 0);

        for ($attempt = 0; $attempt < 10; $attempt++) {
            $this->submit($gallery, [$picture->id])->assertOk();
        }

        $this->submit($gallery, [$picture->id])->assertStatus(429);
    }
}
