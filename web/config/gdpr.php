<?php

use App\Gdpr\GalleriesSource;
use App\Gdpr\OrdersSource;
use App\Gdpr\PicturesSource;
use App\Gdpr\SessionsSource;
use App\Gdpr\TransactionsSource;

// Only Fotobook's GDPR bridge; every other key comes from the package (blazingsun/laravel-gdpr config/gdpr.php).
return [
    // One class per kind of personal data: an export group + an erasure step each (app/Gdpr).
    // Order matters: galleries first (their Google Drive folders are deleted before Google access is revoked).
    'sources' => [
        GalleriesSource::class,
        PicturesSource::class,
        OrdersSource::class,
        TransactionsSource::class,
        SessionsSource::class,
    ],

    // Secrets are never exported (also in User::$hidden). Stripe ids are exported: they identify the subject at Stripe.
    'profile' => [
        'hidden' => ['password', 'remember_token', 'google_access_token', 'google_refresh_token', 'api_token'],
    ],

    // /adminportal has its own guard and table (App\Models\Admin); the "admin" gate accepts only those accounts.
    'routes' => [
        'enabled' => true,
        'user_prefix' => 'privacy',
        'user_middleware' => ['web', 'auth'],
        'guest_prefix' => 'privacy-request',
        'guest_middleware' => ['web'],
        'policy_prefix' => 'legal',
        'admin_prefix' => 'adminportal/gdpr',
        'admin_middleware' => ['web', 'auth:admin', 'can:admin'],
        'consent_path' => 'gdpr/consent',
    ],

    // Picks the admin, photographer or public layout per page (resources/views/layouts/gdpr.blade.php).
    'layout' => [
        'view' => 'layouts.gdpr',
        'section' => 'content',
        'title_section' => 'title',
    ],

    // What Fotobook really stores or loads. Fotobook has no theme or language switch, so those package defaults are left out.
    'builtin_services' => [
        ['key' => 'consent', 'name' => 'Cookie consent', 'category' => 'necessary', 'provider' => 'This site', 'purpose' => 'Remembers your cookie choices and proves them.', 'duration' => 'Up to 180 days', 'cookies' => 'gdpr_consent', 'block' => ''],
        ['key' => 'session', 'name' => 'Sign-in session', 'category' => 'necessary', 'provider' => 'This site', 'purpose' => 'Keeps you signed in and protects forms against forgery.', 'duration' => 'Session', 'cookies' => '{session},XSRF-TOKEN,remember_web_*,remember_admin_*', 'block' => ''],
        // The gallery cannot be shown without them: the photos live on the photographer's Google Drive.
        ['key' => 'google_images', 'name' => 'Gallery photos from Google', 'category' => 'necessary', 'provider' => 'Google', 'purpose' => 'Gallery photos are stored on the photographer\'s Google Drive and loaded from Google\'s servers (www.googleapis.com, lh3.googleusercontent.com), which receive your IP address. Without them the gallery cannot be shown.', 'duration' => 'No cookies are set', 'cookies' => '', 'block' => 'googleapis.com googleusercontent.com'],
        ['key' => 'selection', 'name' => 'Photo selection', 'category' => 'necessary', 'provider' => 'This site', 'purpose' => 'Remembers the photos you are selecting in a gallery until you send them (browser session storage fotobook_selection_*).', 'duration' => 'Until the tab is closed', 'cookies' => '', 'block' => ''],
        ['key' => 'submitted_selection', 'name' => 'Sent selection', 'category' => 'preferences', 'provider' => 'This site', 'purpose' => 'Shows the confirmation of a selection you sent when you come back to the gallery (browser local storage fotobook_submitted_*).', 'duration' => 'Until you clear it or withdraw consent', 'cookies' => '', 'block' => ''],
        ['key' => 'image_cache', 'name' => 'Photo cache', 'category' => 'preferences', 'provider' => 'This site', 'purpose' => 'Keeps copies of gallery photos in your browser (IndexedDB fotobook_image_cache), so they load faster next time. Without it the photos are loaded from Google again.', 'duration' => 'Up to 1 year', 'cookies' => '', 'block' => ''],
    ],
];
