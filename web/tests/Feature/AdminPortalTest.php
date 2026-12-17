<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Gallery;
use App\Models\Order;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminPortalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(PreventRequestForgery::class);
    }

    private function admin(): Admin
    {
        return Admin::create(['username' => 'milorad', 'password' => 'secret-pass']);
    }

    public function test_admin_ensure_creates_the_admin_from_config_and_keeps_it_in_sync(): void
    {
        config(['admin.username' => 'milorad', 'admin.password' => 'first-pass']);
        $this->artisan('admin:ensure')->assertSuccessful();
        $this->artisan('admin:ensure')->assertSuccessful();

        $this->assertSame(1, Admin::count());
        $this->assertTrue(Hash::check('first-pass', Admin::first()->password));

        config(['admin.password' => 'second-pass']);
        $this->artisan('admin:ensure')->assertSuccessful();
        $this->assertTrue(Hash::check('second-pass', Admin::first()->password));
    }

    public function test_admin_ensure_does_nothing_without_credentials(): void
    {
        config(['admin.username' => null, 'admin.password' => null]);

        $this->artisan('admin:ensure')->assertSuccessful();

        $this->assertSame(0, Admin::count());
    }

    public function test_portal_is_closed_to_guests_and_to_normal_users(): void
    {
        foreach (['/adminportal', '/adminportal/transactions'] as $path) {
            $this->get($path)->assertRedirect(route('adminportal.login'));
        }

        $this->actingAs(User::factory()->create())->get('/adminportal')->assertRedirect(route('adminportal.login'));
    }

    public function test_login_rejects_wrong_password_and_accepts_the_right_one(): void
    {
        $this->admin();

        $this->post('/adminportal/login', ['username' => 'milorad', 'password' => 'wrong'])->assertSessionHasErrors('username');
        $this->assertGuest('admin');

        $this->post('/adminportal/login', ['username' => 'milorad', 'password' => 'secret-pass'])->assertRedirect(route('adminportal.index'));
        $this->assertAuthenticated('admin');

        $this->post('/adminportal/logout')->assertRedirect(route('adminportal.login'));
        $this->assertGuest('admin');
    }

    public function test_overview_lists_users_and_money_received(): void
    {
        $user = User::factory()->create(['name' => 'Ana Photographer']);
        Transaction::createPayment($user, 'yearly', 5000, 'pi_1');
        Transaction::createPayment($user, 'monthly', 500, 'pi_2');
        Transaction::createRefund($user, 500, 'pi_2', 're_1');

        $this->actingAs($this->admin(), 'admin')->get('/adminportal')
            ->assertOk()->assertSee('Ana Photographer')->assertSee('50.00 EUR');
    }

    public function test_user_page_shows_that_users_galleries_and_orders(): void
    {
        $user = User::factory()->create();
        $gallery = Gallery::create(['user_id' => $user->id, 'name' => 'Wedding 2026']);
        Order::create(['gallery_id' => $gallery->id, 'client_name' => 'Jane Client', 'client_email' => 'jane@example.com', 'selected_picture_ids' => []]);
        $other = Gallery::create(['user_id' => User::factory()->create()->id, 'name' => 'Somebody Else Gallery']);

        $this->actingAs($this->admin(), 'admin')->get("/adminportal/users/{$user->id}")
            ->assertOk()->assertSee('Wedding 2026')->assertSee('Jane Client')->assertDontSee($other->name);
    }

    public function test_transactions_page_lists_every_users_transactions(): void
    {
        Transaction::createPayment(User::factory()->create(['email' => 'one@example.com']), 'yearly', 5000, 'pi_1');
        Transaction::createPayment(User::factory()->create(['email' => 'two@example.com']), 'monthly', 500, 'pi_2');

        $this->actingAs($this->admin(), 'admin')->get('/adminportal/transactions')
            ->assertOk()->assertSee('one@example.com')->assertSee('two@example.com')->assertSee('55.00 EUR');
    }

    public function test_profile_popup_shows_only_the_users_own_transactions(): void
    {
        config(['subscription.payments_enabled' => true]);
        $user = User::factory()->create(['google_access_token' => 't', 'google_token_expires_at' => now()->addHour()]);
        Transaction::createPayment($user, 'yearly', 5000, 'pi_mine');
        Transaction::createPayment(User::factory()->create(), 'monthly', 777, 'pi_other');

        $this->actingAs($user)->get('/profile')
            ->assertOk()->assertSee('data-dialog-open="transactions-dialog"', false)
            ->assertSee('50.00 EUR')->assertDontSee('7.77 EUR');
    }
}
