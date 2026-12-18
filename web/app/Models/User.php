<?php

namespace App\Models;

use Google\Client as GoogleClient;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'google_access_token',
        'google_refresh_token',
        'google_token_expires_at',
        'google_email',
        'api_token',
        'subscription_tier',
        'stripe_customer_id',
        'stripe_subscription_id',
        'stripe_last_payment_intent_id',
        'subscription_ends_at',
        'first_subscription_at',
        'has_purchased_monthly',
        'has_purchased_yearly',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'google_access_token',
        'google_refresh_token',
        'api_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'google_token_expires_at' => 'datetime',
            'subscription_ends_at' => 'datetime',
            'first_subscription_at' => 'datetime',
            'password' => 'hashed',
            'has_purchased_monthly' => 'boolean',
            'has_purchased_yearly' => 'boolean',
        ];
    }

    /**
     * Get galleries owned by this user.
     */
    public function galleries(): HasMany
    {
        return $this->hasMany(Gallery::class);
    }

    /**
     * Orders on this user's galleries that were never opened or exported.
     */
    public function newOrdersCount(): int
    {
        return Order::whereNull('seen_at')->whereIn('gallery_id', $this->galleries()->select('id'))->count();
    }

    /**
     * Get transactions for this user.
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class)->orderBy('created_at', 'desc');
    }

    /**
     * Route to send the user to after login or email verification:
     * the dashboard, or the Google connect page while Google is not connected yet.
     */
    public function homeRouteName(): string
    {
        return $this->isGoogleConnected() ? 'dashboard' : 'google.connect';
    }

    /**
     * Check if user has connected Google account.
     */
    public function isGoogleConnected(): bool
    {
        return ! empty($this->google_access_token);
    }

    /**
     * Check if the Google access token is expired.
     */
    public function isGoogleTokenExpired(): bool
    {
        if (! $this->isGoogleConnected()) {
            return true;
        }

        if (! $this->google_token_expires_at) {
            return true;
        }

        // Token is expired if expiration is in the past (with 5 minute buffer)
        return $this->google_token_expires_at->lte(now()->addMinutes(5));
    }

    /**
     * Check and refresh Google token if needed.
     * Returns status: 'valid', 'refreshed', or 'needs_reconnect'
     */
    public function checkAndRefreshGoogleToken(): array
    {
        // Not connected at all
        if (! $this->isGoogleConnected()) {
            return [
                'status' => 'not_connected',
                'message' => 'Google account not connected',
                'valid' => false,
            ];
        }

        // Token not expired - all good
        if (! $this->isGoogleTokenExpired()) {
            return [
                'status' => 'valid',
                'message' => 'Google connection is active',
                'valid' => true,
                'email' => $this->google_email,
                'expires_at' => $this->google_token_expires_at?->toIso8601String(),
            ];
        }

        // Token expired - try to refresh
        if (empty($this->google_refresh_token)) {
            return [
                'status' => 'needs_reconnect',
                'message' => 'No refresh token available. Please reconnect your Google account.',
                'valid' => false,
            ];
        }

        try {
            $refreshed = $this->refreshGoogleToken();

            if ($refreshed) {
                return [
                    'status' => 'refreshed',
                    'message' => 'Google token refreshed successfully',
                    'valid' => true,
                    'email' => $this->google_email,
                    'expires_at' => $this->google_token_expires_at?->toIso8601String(),
                ];
            }

            return [
                'status' => 'needs_reconnect',
                'message' => 'Failed to refresh token. Please reconnect your Google account.',
                'valid' => false,
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'needs_reconnect',
                'message' => 'Google authentication expired. Please reconnect your Google account.',
                'valid' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Refresh the Google access token using the refresh token.
     * Returns true if successful, false otherwise.
     */
    public function refreshGoogleToken(): bool
    {
        if (empty($this->google_refresh_token)) {
            return false;
        }

        $client = new GoogleClient;
        $client->setClientId(config('services.google.client_id'));
        $client->setClientSecret(config('services.google.client_secret'));

        try {
            $client->fetchAccessTokenWithRefreshToken($this->google_refresh_token);
            $newToken = $client->getAccessToken();

            // Check if refresh failed (Google returns error in the token array)
            if (isset($newToken['error'])) {
                return false;
            }

            // Update the stored tokens
            $this->update([
                'google_access_token' => $newToken['access_token'],
                'google_token_expires_at' => now()->addSeconds($newToken['expires_in'] ?? 3600),
                // Google may return a new refresh token, update it if provided
                'google_refresh_token' => $newToken['refresh_token'] ?? $this->google_refresh_token,
            ]);

            return true;
        } catch (\Exception $e) {
            // Log the error for debugging
            \Log::warning('Google token refresh failed for user '.$this->id.': '.$e->getMessage());

            return false;
        }
    }

    /**
     * Generate a new API token for desktop app authentication.
     * Returns the plain token (store this in desktop app).
     * The hashed version is stored in the database.
     */
    public function generateApiToken(): string
    {
        $plainToken = Str::random(80);
        $this->api_token = hash('sha256', $plainToken);
        $this->save();

        return $plainToken;
    }

    /**
     * Revoke the current API token.
     */
    public function revokeApiToken(): void
    {
        $this->api_token = null;
        $this->save();
    }

    /**
     * Get the user's initials for avatar display.
     */
    public function getInitialsAttribute(): string
    {
        $words = explode(' ', $this->name);
        $initials = '';

        foreach (array_slice($words, 0, 2) as $word) {
            $initials .= strtoupper(substr($word, 0, 1));
        }

        return $initials;
    }

    /**
     * Check if user has an active paid subscription.
     */
    public function hasActiveSubscription(): bool
    {
        if ($this->subscription_tier === 'free') {
            return false;
        }

        // Check if subscription is still valid
        if ($this->subscription_ends_at && $this->subscription_ends_at->isFuture()) {
            return true;
        }

        return false;
    }

    /**
     * Get the cancellation period in days from config.
     */
    public function getCancellationPeriodDays(): int
    {
        return config('subscription.cancellation_period_days', 15);
    }

    /**
     * Check if user can cancel subscription (within cancellation period of first purchase).
     */
    public function canCancelSubscription(): bool
    {
        if (! $this->hasActiveSubscription()) {
            return false;
        }

        if (! $this->first_subscription_at) {
            return false;
        }

        $cancellationPeriod = $this->getCancellationPeriodDays();
        $daysSinceFirstSubscription = $this->first_subscription_at->diffInDays(now());

        return $daysSinceFirstSubscription <= $cancellationPeriod;
    }

    /**
     * Get days remaining in cancellation window.
     */
    public function getDaysToCancelSubscription(): int
    {
        if (! $this->hasActiveSubscription() || ! $this->first_subscription_at) {
            return 0;
        }

        $cancellationPeriod = $this->getCancellationPeriodDays();
        $cancelDeadline = $this->first_subscription_at->copy()->addDays($cancellationPeriod);
        $daysRemaining = now()->diffInDays($cancelDeadline, false);

        return max(0, (int) $daysRemaining);
    }

    /**
     * Get subscription limits for this user.
     */
    public function getSubscriptionLimits(): array
    {
        // Payments switched off: nobody can pay, so nobody is limited.
        if (! config('subscription.payments_enabled') || $this->hasActiveSubscription()) {
            return config('subscription.limits.paid');
        }

        return config('subscription.limits.free');
    }

    /**
     * Check if user can create another gallery.
     */
    public function canCreateGallery(): bool
    {
        $limits = $this->getSubscriptionLimits();

        if ($limits['max_galleries'] === null) {
            return true; // unlimited
        }

        return $this->galleries()->count() < $limits['max_galleries'];
    }

    /**
     * Get remaining gallery count.
     */
    public function getRemainingGalleries(): ?int
    {
        $limits = $this->getSubscriptionLimits();

        if ($limits['max_galleries'] === null) {
            return null; // unlimited
        }

        return max(0, $limits['max_galleries'] - $this->galleries()->count());
    }

    /**
     * Check if user can create a gallery with given picture count.
     */
    public function canCreateGalleryWithPictures(int $pictureCount): bool
    {
        $limits = $this->getSubscriptionLimits();

        if ($limits['max_pictures_per_gallery'] === null) {
            return true; // unlimited
        }

        return $pictureCount <= $limits['max_pictures_per_gallery'];
    }
}
