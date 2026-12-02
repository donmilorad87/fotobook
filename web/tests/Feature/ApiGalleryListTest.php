<?php

namespace Tests\Feature;

use App\Models\Gallery;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiGalleryListTest extends TestCase
{
    use RefreshDatabase;

    private function photographer(): User
    {
        return User::factory()->create(['google_access_token' => 'token', 'google_token_expires_at' => now()->addDay()]);
    }

    public function test_list_names_the_computer_each_gallery_was_uploaded_from(): void
    {
        $photographer = $this->photographer();
        Gallery::create(['user_id' => $photographer->id, 'name' => 'From the studio', 'device_name' => 'studio-pc']);
        Gallery::create(['user_id' => $photographer->id, 'name' => 'Uploaded before device names']);
        Gallery::create(['user_id' => $this->photographer()->id, 'name' => 'Someone else', 'device_name' => 'other-pc']);

        $galleries = $this->withToken($photographer->generateApiToken())
            ->getJson('/api/galleries')
            ->assertOk()
            ->json('galleries');

        $this->assertSame(
            ['From the studio' => 'studio-pc', 'Uploaded before device names' => null],
            array_column($galleries, 'device_name', 'name'),
        );
        $this->assertSame([0, 0], array_column($galleries, 'picture_count'));
    }
}
