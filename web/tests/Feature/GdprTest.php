<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Gallery;
use App\Models\Order;
use App\Models\Picture;
use App\Models\Transaction;
use App\Models\User;
use App\Services\GoogleDriveService;
use App\Services\ImageCacheService;
use App\Services\StripeService;
use BlazingSun\Gdpr\Blocking\HtmlBlocker;
use BlazingSun\Gdpr\Consent\Catalog;
use BlazingSun\Gdpr\Facades\Gdpr;
use BlazingSun\Gdpr\Models\Acceptance;
use BlazingSun\Gdpr\Models\Policy;
use Database\Seeders\LegalSeeder;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Mockery;
use Tests\TestCase;

class GdprTest extends TestCase
{
    use RefreshDatabase;

    private const SECRETS = ['google-access-secret', 'google-refresh-secret', 'api-token-hash-secret'];

    /** A photographer with Google + Stripe ids, one gallery (picture + client order) and one payment. */
    private function photographer(): User
    {
        $user = User::factory()->create([
            'google_access_token' => self::SECRETS[0],
            'google_refresh_token' => self::SECRETS[1],
            'google_token_expires_at' => now()->addHour(),
            'google_email' => 'photographer@gmail.test',
            'api_token' => self::SECRETS[2],
            'stripe_customer_id' => 'cus_test123',
        ]);
        $gallery = Gallery::create(['user_id' => $user->id, 'name' => 'Wedding Ana', 'google_drive_folder_id' => 'folder-1']);
        $picture = Picture::create(['gallery_id' => $gallery->id, 'original_filename' => 'IMG_0001.jpg', 'google_drive_url' => 'https://drive.google.com/uc?id=file-1', 'google_drive_file_id' => 'file-1']);
        Order::create(['gallery_id' => $gallery->id, 'client_name' => 'Ana Client', 'client_email' => 'ana@client.test', 'selected_picture_ids' => [$picture->id]]);
        Transaction::createPayment($user, 'monthly', 500, 'pi_test_1');

        return $user;
    }

    /** @var list<array{0: string, 1: int}> outside calls made by the erasure: [call, DB transaction level at that moment] */
    private array $outsideCalls = [];

    /** Fakes the outside services; each call is recorded (assertions inside would be caught by the erasure's logging). */
    private function fakeOutsideServices(?GoogleDriveService $drive = null): void
    {
        $record = fn (string $call) => function () use ($call) {
            $this->outsideCalls[] = [$call, DB::transactionLevel()];

            return true;
        };
        if ($drive === null) {
            $drive = Mockery::mock(GoogleDriveService::class);
            $drive->shouldReceive('deleteFolder')->with('folder-1')->andReturnUsing($record('drive:delete-folder'));
        }
        $drive->shouldReceive('revokeAccess')->andReturnUsing($record('google:revoke'));
        $this->app->bind(GoogleDriveService::class, fn () => $drive);

        $cache = Mockery::mock(ImageCacheService::class);
        $cache->shouldReceive('invalidateMultipleImageCache')->with(['file-1'])->andReturnUsing($record('redis:forget'));
        $this->app->instance(ImageCacheService::class, $cache);

        $stripe = Mockery::mock(StripeService::class);
        $stripe->shouldReceive('deleteCustomer')->with('cus_test123')->andReturnUsing($record('stripe:delete-customer'));
        $this->app->instance(StripeService::class, $stripe);
    }

    private function exportGroups(User $user): array
    {
        return collect(Gdpr::export($user)['groups'])->keyBy('key')->all();
    }

    public function test_export_holds_galleries_pictures_orders_and_transactions(): void
    {
        $groups = $this->exportGroups($this->photographer());

        foreach (['profile', 'galleries', 'pictures', 'orders', 'transactions', 'sessions'] as $key) {
            $this->assertArrayHasKey($key, $groups);
        }
        $this->assertSame('Wedding Ana', $groups['galleries']['items'][0]['name']);
        $this->assertSame('IMG_0001.jpg', $groups['pictures']['items'][0]['original_filename']);
        $this->assertSame('ana@client.test', $groups['orders']['items'][0]['client_email']);
        $this->assertSame(500, $groups['transactions']['items'][0]['amount']);
        $this->assertSame('cus_test123', $groups['profile']['items'][0]['stripe_customer_id']);
    }

    public function test_export_never_contains_tokens_or_passwords(): void
    {
        $user = $this->photographer();
        $json = json_encode(Gdpr::export($user));

        foreach (self::SECRETS as $secret) {
            $this->assertStringNotContainsString($secret, $json);
        }
        $profile = $this->exportGroups($user)['profile']['items'][0];
        foreach (['password', 'remember_token', 'google_access_token', 'google_refresh_token', 'api_token'] as $column) {
            $this->assertArrayNotHasKey($column, $profile);
        }
    }

    public function test_erase_removes_content_and_keeps_transactions_without_the_user(): void
    {
        $user = $this->photographer();
        $this->fakeOutsideServices();
        $level = DB::transactionLevel(); // 1 inside RefreshDatabase; the erasure's own transaction is one deeper

        Gdpr::erase($user);

        // Only after the erasure committed, and Drive folders before Google access is revoked.
        $this->assertSame([['redis:forget', $level], ['drive:delete-folder', $level], ['google:revoke', $level], ['stripe:delete-customer', $level]], $this->outsideCalls);
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertSame(0, Gallery::count());
        $this->assertSame(0, Picture::count());
        $this->assertSame(0, Order::count());
        $transaction = Transaction::sole();
        $this->assertNull($transaction->user_id);
        $this->assertSame('pi_test_1', $transaction->stripe_payment_intent_id);
    }

    public function test_erase_removes_sign_in_sessions_and_reset_tokens(): void
    {
        $user = $this->photographer();
        $this->fakeOutsideServices();
        DB::table('sessions')->insert(['id' => 'sess-1', 'user_id' => $user->id, 'ip_address' => '10.0.0.1', 'user_agent' => 'UA', 'payload' => '', 'last_activity' => time()]);
        DB::table('password_reset_tokens')->insert(['email' => $user->email, 'token' => 'hash', 'created_at' => now()]);

        Gdpr::erase($user);

        $this->assertSame(0, DB::table('sessions')->count());
        $this->assertSame(0, DB::table('password_reset_tokens')->count());
    }

    public function test_outside_services_are_untouched_when_the_erasure_rolls_back(): void
    {
        $user = $this->photographer();
        $this->fakeOutsideServices();
        Gdpr::eraser('zz_failing', fn () => throw new \RuntimeException('boom'));

        try {
            Gdpr::erase($user);
            $this->fail('The erasure should have failed');
        } catch (\RuntimeException $exception) {
            $this->assertSame('boom', $exception->getMessage());
        }

        $this->assertSame([], $this->outsideCalls);
        $this->assertDatabaseHas('users', ['id' => $user->id]);
        $this->assertSame(1, Gallery::count());
    }

    public function test_a_failing_outside_service_is_logged_and_does_not_stop_the_others(): void
    {
        $user = $this->photographer();
        $drive = Mockery::mock(GoogleDriveService::class);
        $drive->shouldReceive('deleteFolder')->once()->andThrow(new \RuntimeException('Drive down'));
        $this->fakeOutsideServices($drive);
        Log::spy();

        Gdpr::erase($user);

        $this->assertSame(['redis:forget', 'google:revoke', 'stripe:delete-customer'], array_column($this->outsideCalls, 0));
        Log::shouldHaveReceived('warning')->with('GDPR erasure: could not delete a Google Drive folder', Mockery::on(fn ($context) => $context['error'] === 'Drive down'));
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    public function test_user_deletes_own_account_from_the_privacy_zone(): void
    {
        $user = $this->photographer();
        $this->fakeOutsideServices();
        $this->withoutMiddleware(PreventRequestForgery::class);

        $this->actingAs($user)->get(route('gdpr.privacy.index'))->assertOk()->assertSee('Wedding Ana');
        $this->actingAs($user)->delete(route('gdpr.privacy.destroy'), ['password' => 'password', 'confirm' => '1'])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertGuest();
    }

    public function test_profile_page_links_to_the_privacy_zone(): void
    {
        $user = User::factory()->create(['google_access_token' => 'x', 'google_token_expires_at' => now()->addHour()]);

        $this->actingAs($user)->get(route('profile.edit'))->assertOk()->assertSee(route('gdpr.privacy.index'));
    }

    public function test_banner_renders_on_public_auth_and_app_pages(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('data-gdpr-banner', false)->assertSee(route('gdpr.policy.show', 'cookies'));
        $gallery = Gallery::create(['user_id' => User::factory()->create()->id, 'name' => 'Public']);
        $this->get(route('public.gallery', $gallery->slug))->assertOk()->assertSee('data-gdpr-banner', false);
    }

    public function test_google_images_are_a_necessary_service_and_never_held_back(): void
    {
        $catalog = app(Catalog::class);
        $services = $catalog->services();

        $this->assertSame('necessary', $services['google_images']['category']);
        $this->assertContains('google_images', $catalog->necessaryServices());
        $blocker = app(HtmlBlocker::class);
        foreach (['https://www.googleapis.com/drive/v3/files/x?alt=media', 'https://lh3.googleusercontent.com/d/x=w1920'] as $url) {
            $html = '<!DOCTYPE html><html><body><script src="'.$url.'"></script></body></html>';
            $this->assertStringNotContainsString('data-gdpr-src', $blocker->transform($html, 'local.fotobook.com'));
        }
    }

    public function test_browser_storage_is_listed_in_the_cookie_catalog(): void
    {
        $services = app(Catalog::class)->services();

        $this->assertSame('necessary', $services['selection']['category']);
        $this->assertSame('preferences', $services['submitted_selection']['category']);
        $this->assertSame('preferences', $services['image_cache']['category']);
    }

    public function test_registration_requires_terms_and_records_the_acceptance(): void
    {
        $this->seed(LegalSeeder::class);
        $this->withoutMiddleware(PreventRequestForgery::class);
        $form = ['name' => 'New', 'email' => 'new@example.test', 'password' => 'password123', 'password_confirmation' => 'password123'];

        $this->post('/register', $form)->assertSessionHasErrors(['gdpr_terms', 'gdpr_age']);
        $this->assertSame(0, User::count());

        $this->post('/register', $form + ['gdpr_terms' => '1', 'gdpr_age' => '1'])->assertRedirect(route('verification.notice'));
        $user = User::sole();
        $this->assertSame(['age', 'privacy', 'terms'], Acceptance::where('user_id', $user->id)->orderBy('document')->pluck('document')->all());
        $this->assertSame(1, Acceptance::where('user_id', $user->id)->where('document', 'terms')->value('version'));
    }

    public function test_legal_seeder_publishes_each_policy_once(): void
    {
        $this->seed(LegalSeeder::class);
        $this->seed(LegalSeeder::class);

        foreach (['terms', 'privacy', 'cookies'] as $document) {
            $this->assertSame(1, Policy::where('document', $document)->count());
            $this->get(route('gdpr.policy.show', $document))->assertOk();
        }
        $this->assertStringContainsString('googleusercontent.com', Policy::current('cookies')->body);
    }

    public function test_admin_guard_reaches_the_gdpr_admin_area(): void
    {
        $admin = Admin::create(['username' => 'boss', 'password' => 'secret-pass']);

        $this->actingAs($admin, 'admin')->get(route('gdpr.admin.dashboard'))->assertOk();
        $this->assertFalse(Gdpr::isAdmin(User::factory()->create()));
        $this->assertTrue(Gdpr::isAdmin($admin));
    }

    public function test_only_photographers_are_asked_to_accept_the_terms_again(): void
    {
        $this->seed(LegalSeeder::class);
        $admin = Admin::create(['username' => 'boss', 'password' => 'secret-pass']);
        $photographer = User::factory()->create(['google_access_token' => 'x', 'google_token_expires_at' => now()->addHour()]);

        $this->actingAs($admin, 'admin')->get(route('gdpr.admin.dashboard'))->assertOk()->assertDontSee('data-gdpr-reconsent', false);
        $this->actingAs($photographer)->get(route('profile.edit'))->assertOk()->assertSee('data-gdpr-reconsent', false);
    }

    public function test_guests_and_photographers_never_reach_the_gdpr_admin_area(): void
    {
        $this->get(route('gdpr.admin.dashboard'))->assertRedirect(route('adminportal.login'));

        $this->actingAs(User::factory()->create())->get(route('gdpr.admin.dashboard'))->assertRedirect(route('adminportal.login'));
    }

    public function test_retention_task_is_scheduled_daily(): void
    {
        $this->artisan('schedule:list')->expectsOutputToContain('gdpr:retention')->assertSuccessful();
    }
}
