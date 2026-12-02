<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DownloadPageTest extends TestCase
{
    use RefreshDatabase;

    private function photographer(): User
    {
        return User::factory()->create(['google_access_token' => 'token', 'google_token_expires_at' => now()->addDay()]);
    }

    public function test_page_links_to_the_latest_build_for_every_system(): void
    {
        $response = $this->actingAs($this->photographer())->get('/download')->assertOk();

        foreach (['fotobook-windows-x64.zip', 'fotobook-macos.zip', 'fotobook-linux-x64.tar.gz'] as $file) {
            $response->assertSee('href="https://github.com/donmilorad87/fotobook/releases/latest/download/'.$file.'"', false);
        }
        $response->assertDontSee('Download links will be available soon');
    }

    public function test_the_visitors_own_system_is_the_highlighted_download(): void
    {
        $response = $this->actingAs($this->photographer())
            ->withHeader('User-Agent', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7)')
            ->get('/download');

        $response->assertSee('fotobook-macos.zip" class="btn btn-lg btn-primary"', false);
        $this->assertSame(1, substr_count($response->getContent(), 'btn btn-lg btn-primary'));
    }

    public function test_guests_cannot_open_the_page(): void
    {
        $this->get('/download')->assertRedirect(route('login'));
    }
}
