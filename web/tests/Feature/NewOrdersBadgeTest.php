<?php

namespace Tests\Feature;

use App\Models\Gallery;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NewOrdersBadgeTest extends TestCase
{
    use RefreshDatabase;

    private function photographer(): User
    {
        return User::factory()->create(['google_access_token' => 'token', 'google_token_expires_at' => now()->addDay()]);
    }

    private function order(User $photographer): Order
    {
        $gallery = Gallery::create(['user_id' => $photographer->id, 'name' => 'Wedding 2024']);

        return Order::create([
            'gallery_id' => $gallery->id,
            'client_name' => 'Jane Smith',
            'client_email' => 'jane@example.com',
            'selected_picture_ids' => [],
        ]);
    }

    public function test_sidebar_shows_the_number_of_new_orders_of_this_photographer_only(): void
    {
        $photographer = $this->photographer();
        $this->order($photographer);
        $this->order($photographer);
        $this->order($this->photographer());

        $this->assertSame(2, $photographer->newOrdersCount());
        $this->actingAs($photographer)->get('/orders')
            ->assertOk()
            ->assertSee('aria-label="2 new orders"', false);
    }

    public function test_no_badge_without_new_orders(): void
    {
        $this->actingAs($this->photographer())->get('/orders')
            ->assertOk()
            ->assertDontSee('sidebar-nav-badge');
    }

    public function test_viewing_an_order_marks_it_as_seen(): void
    {
        $photographer = $this->photographer();
        $order = $this->order($photographer);

        $this->actingAs($photographer)->get("/orders/{$order->id}")
            ->assertOk()
            ->assertDontSee('sidebar-nav-badge');

        $this->assertNotNull($order->fresh()->seen_at);
        $this->assertSame(0, $photographer->newOrdersCount());
    }

    public function test_exporting_an_order_marks_it_as_seen(): void
    {
        $photographer = $this->photographer();
        $order = $this->order($photographer);

        $this->actingAs($photographer)->get("/orders/{$order->id}/export")->assertOk();

        $this->assertNotNull($order->fresh()->seen_at);
    }

    public function test_seen_time_is_set_once(): void
    {
        $photographer = $this->photographer();
        $order = $this->order($photographer);

        $this->travelTo(now()->startOfSecond());
        $this->actingAs($photographer)->get("/orders/{$order->id}");
        $firstSeenAt = $order->fresh()->seen_at;

        $this->travel(1)->hours();
        $this->actingAs($photographer)->get("/orders/{$order->id}/export");

        $this->assertTrue($firstSeenAt->equalTo($order->fresh()->seen_at));
    }

    public function test_another_photographer_cannot_mark_an_order_as_seen(): void
    {
        $order = $this->order($this->photographer());

        $this->actingAs($this->photographer())->get("/orders/{$order->id}")->assertForbidden();
        $this->actingAs($this->photographer())->get("/orders/{$order->id}/export")->assertForbidden();

        $this->assertNull($order->fresh()->seen_at);
    }

    public function test_orders_list_marks_only_unseen_orders_as_new(): void
    {
        $photographer = $this->photographer();
        $this->order($photographer);

        $this->actingAs($photographer)->get('/orders')->assertSee('badge-success">New', false);

        Order::query()->update(['seen_at' => now()]);

        $this->actingAs($photographer)->get('/orders')->assertDontSee('badge-success">New', false);
    }
}
