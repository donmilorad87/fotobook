@extends('layouts.app')

@section('title', 'Profile')
@section('page-title', 'Profile Settings')

@section('content')
<div class="profile-page">
    <div class="profile-section">
        <div class="profile-section-header">
            <h2>Profile Information</h2>
            <p>Update your account information.</p>
        </div>
        <form action="{{ route('profile.update') }}" method="POST">
            @csrf
            @method('PUT')
            <div class="profile-section-body">
                <div class="profile-form-row">
                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="name" class="form-label">Name</label>
                        <input type="text" name="name" id="name" class="form-input" value="{{ old('name', $user->name) }}" required>
                        @error('name')
                            <p class="form-error">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" name="email" id="email" class="form-input" value="{{ old('email', $user->email) }}" required>
                        @error('email')
                            <p class="form-error">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>
            <div class="profile-actions">
                <span></span>
                <button type="submit" class="btn btn-primary">Save Changes</button>
            </div>
        </form>
    </div>

    <div class="profile-section">
        <div class="profile-section-header">
            <h2>Change Password</h2>
            <p>Update your password to keep your account secure.</p>
        </div>
        <form action="{{ route('profile.update') }}" method="POST">
            @csrf
            @method('PUT')
            <input type="hidden" name="name" value="{{ $user->name }}">
            <input type="hidden" name="email" value="{{ $user->email }}">
            <div class="profile-section-body">
                <div class="form-group">
                    <label for="current_password" class="form-label">Current Password</label>
                    <input type="password" name="current_password" id="current_password" class="form-input">
                    @error('current_password')
                        <p class="form-error">{{ $message }}</p>
                    @enderror
                </div>
                <div class="profile-form-row">
                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="new_password" class="form-label">New Password</label>
                        <input type="password" name="new_password" id="new_password" class="form-input">
                        @error('new_password')
                            <p class="form-error">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="new_password_confirmation" class="form-label">Confirm New Password</label>
                        <input type="password" name="new_password_confirmation" id="new_password_confirmation" class="form-input">
                    </div>
                </div>
            </div>
            <div class="profile-actions">
                <span></span>
                <button type="submit" class="btn btn-primary">Update Password</button>
            </div>
        </form>
    </div>

    <div class="profile-section">
        <div class="profile-section-header">
            <h2>Google Drive Connection</h2>
            <p>Manage your Google Drive connection for photo storage.</p>
        </div>
        <div class="profile-section-body">
            <div id="google-connection-container">
                @if($user->isGoogleConnected())
                    {{-- Initial loading state while checking token validity --}}
                    <div id="google-status-loading" class="google-connection-status google-connection-status--loading">
                        <div class="connection-info">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" style="color: #6b7280;" class="animate-spin">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                            </svg>
                            <div class="connection-text">
                                <h4>Checking connection...</h4>
                                <p>Verifying your Google Drive connection status.</p>
                            </div>
                        </div>
                    </div>

                    {{-- Connected state (shown after successful check) --}}
                    <div id="google-status-connected" class="google-connection-status google-connection-status--connected" style="display: none;">
                        <div class="connection-info">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" style="color: #22c55e;">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <div class="connection-text">
                                <h4>Connected</h4>
                                <p id="google-status-message">Your Google Drive is connected and ready for uploads.</p>
                            </div>
                        </div>
                        <form action="{{ route('google.disconnect') }}" method="POST">
                            @csrf
                            <button type="submit" class="btn btn-secondary btn-sm">Disconnect</button>
                        </form>
                    </div>

                    {{-- Needs reconnect state (shown when token refresh fails) --}}
                    <div id="google-status-expired" class="google-connection-status google-connection-status--expired" style="display: none;">
                        <div class="connection-info">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" style="color: #ef4444;">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                            <div class="connection-text">
                                <h4>Connection Expired</h4>
                                <p id="google-expired-message">Your Google connection has expired. Please reconnect to continue uploading photos.</p>
                            </div>
                        </div>
                        <a href="{{ route('google.redirect') }}" class="btn btn-primary btn-sm">Reconnect Google</a>
                    </div>
                @else
                    <div class="google-connection-status google-connection-status--disconnected">
                        <div class="connection-info">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" style="color: #f59e0b;">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                            <div class="connection-text">
                                <h4>Not Connected</h4>
                                <p>Connect your Google account to enable photo uploads.</p>
                            </div>
                        </div>
                        <a href="{{ route('google.redirect') }}" class="btn btn-primary btn-sm">Connect</a>
                    </div>
                @endif
            </div>
        </div>
    </div>

    @if(config('subscription.payments_enabled'))
    <div class="profile-section">
        <div class="profile-section-header">
            <h2>Subscription</h2>
            <p>Manage your subscription plan.</p>
        </div>
        <div class="profile-section-body">
            @if($user->hasActiveSubscription())
                <div class="subscription-status subscription-status--active">
                    <div class="subscription-info">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" style="color: #22c55e;">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <div class="subscription-text">
                            <h4>{{ ucfirst($user->subscription_tier) }} Plan</h4>
                            <p>Your subscription is active until <strong>{{ $user->subscription_ends_at->format('F j, Y') }}</strong></p>
                        </div>
                    </div>
                    <div class="subscription-actions">
                        <a href="{{ route('pricing') }}" class="btn btn-primary btn-sm">Extend Subscription</a>
                        <button type="button" class="btn btn-secondary btn-sm" data-dialog-open="transactions-dialog">Transactions</button>
                        @if($user->canCancelSubscription())
                            <form action="{{ route('subscription.cancel') }}" method="POST" onsubmit="return confirm('Are you sure you want to cancel? You will lose access to premium features immediately.')">
                                @csrf
                                <button type="submit" class="btn btn-danger btn-sm">Cancel ({{ $user->getDaysToCancelSubscription() }} days left)</button>
                            </form>
                        @endif
                    </div>
                </div>
            @else
                <div class="subscription-status subscription-status--free">
                    <div class="subscription-info">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" style="color: #6b7280;">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <div class="subscription-text">
                            <h4>Free Plan</h4>
                            <p>You are on the free plan with limited features.</p>
                        </div>
                    </div>
                    <div class="subscription-actions">
                        <a href="{{ route('pricing') }}" class="btn btn-primary btn-sm">Upgrade</a>
                        <button type="button" class="btn btn-secondary btn-sm" data-dialog-open="transactions-dialog">Transactions</button>
                    </div>
                </div>
            @endif

            <dialog id="transactions-dialog" class="dialog" aria-labelledby="transactions-dialog-title">
                <div class="dialog__header">
                    <h3 id="transactions-dialog-title">Your transactions</h3>
                    <button type="button" class="btn btn-secondary btn-sm" data-dialog-close>Close</button>
                </div>
                @include('partials.transactions-table')
            </dialog>
        </div>
    </div>
    @endif

    <section class="profile-section" aria-labelledby="privacy-heading">
        <div class="profile-section-header">
            <h2 id="privacy-heading">{{ __('Privacy and your data') }}</h2>
            <p>{{ __('See and download everything we hold about you, manage your consents or delete your account.') }}</p>
        </div>
        <div class="profile-actions">
            <span></span>
            <a href="{{ route('gdpr.privacy.index') }}" class="btn btn-secondary">{{ __('Open privacy settings') }}</a>
        </div>
    </section>
</div>

@if($user->isGoogleConnected())
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    checkGoogleStatus();
});

async function checkGoogleStatus() {
    const loadingEl = document.getElementById('google-status-loading');
    const connectedEl = document.getElementById('google-status-connected');
    const expiredEl = document.getElementById('google-status-expired');
    const messageEl = document.getElementById('google-status-message');
    const expiredMessageEl = document.getElementById('google-expired-message');

    try {
        const response = await fetch('{{ route("google.status") }}', {
            method: 'GET',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            credentials: 'same-origin',
        });

        const data = await response.json();

        // Hide loading
        if (loadingEl) loadingEl.style.display = 'none';

        if (data.valid) {
            // Show connected status
            if (connectedEl) {
                connectedEl.style.display = 'flex';
                if (messageEl && data.email) {
                    messageEl.textContent = `Connected as ${data.email}. Your Google Drive is ready for uploads.`;
                }
            }
        } else {
            // Show expired/needs reconnect status
            if (expiredEl) {
                expiredEl.style.display = 'flex';
                if (expiredMessageEl && data.message) {
                    expiredMessageEl.textContent = data.message;
                }
            }
        }
    } catch (error) {
        console.error('Failed to check Google status:', error);
        // On error, show connected state (optimistic)
        if (loadingEl) loadingEl.style.display = 'none';
        if (connectedEl) connectedEl.style.display = 'flex';
    }
}
</script>
@endpush
@endif
@endsection
