@extends('layouts.public')

@section('title', 'Pricing')

@section('content')
<div class="pricing-page">
    <div class="pricing-header">
        <h1>Choose Your Plan</h1>
        <p>Start free, upgrade when you need more</p>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if(session('warning'))
        <div class="alert alert-warning">{{ session('warning') }}</div>
    @endif

    @if(session('error'))
        <div class="alert alert-error">{{ session('error') }}</div>
    @endif

    {{-- Show subscription status if user has active subscription --}}
    @if($hasActiveSubscription && $subscriptionEndsAt)
        <div class="subscription-banner">
            <div class="subscription-banner-icon">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div class="subscription-banner-content">
                <h3>You have subscribed up to {{ $subscriptionEndsAt->format('F j, Y') }}</h3>
                <p>You can extend your subscription by purchasing more time below.</p>
            </div>
            @if($canCancel)
                <div class="subscription-banner-actions">
                    <form action="{{ route('subscription.cancel') }}" method="POST" onsubmit="return confirm('Are you sure you want to cancel? You will lose access to premium features immediately.')">
                        @csrf
                        <button type="submit" class="btn btn--danger btn--sm">Cancel ({{ $daysToCancel }} days left)</button>
                    </form>
                </div>
            @endif
        </div>
    @endif

    <div class="pricing-grid">
        <!-- Free Tier -->
        <div class="pricing-card {{ !$hasActiveSubscription ? 'pricing-card--current' : '' }}">
            @if(!$hasActiveSubscription)
                <div class="pricing-card-badge pricing-card-badge--gray">Current Plan</div>
            @endif
            <div class="pricing-card-header">
                <h2>Free</h2>
                <div class="pricing-card-price">
                    <span class="price">0</span>
                    <span class="currency">EUR</span>
                </div>
            </div>
            <ul class="pricing-card-features">
                <li>{{ $limits['max_galleries'] }} galleries</li>
                <li>{{ $limits['max_pictures_per_gallery'] }} pictures per gallery</li>
                <li>Public gallery links</li>
                <li>Client photo selection</li>
                <li>Order export</li>
            </ul>
        </div>

        <!-- Monthly Tier -->
        <div class="pricing-card {{ $hasPurchasedMonthly && $hasActiveSubscription ? 'pricing-card--current' : '' }}">
            @if($hasPurchasedMonthly && $hasActiveSubscription)
                <div class="pricing-card-badge pricing-card-badge--green">Active</div>
            @endif
            <div class="pricing-card-header">
                <h2>Monthly</h2>
                <div class="pricing-card-price">
                    <span class="price">{{ $prices['monthly'] }}</span>
                    <span class="currency">EUR</span>
                    <span class="period">/month</span>
                </div>
            </div>
            <ul class="pricing-card-features">
                <li><strong>Unlimited</strong> galleries</li>
                <li><strong>Unlimited</strong> pictures per gallery</li>
                <li>Public gallery links</li>
                <li>Client photo selection</li>
                <li>Order export</li>
                <li>Priority support</li>
            </ul>
            <div class="pricing-card-action">
                @auth
                    <form action="{{ route('subscription.checkout') }}" method="POST">
                        @csrf
                        <input type="hidden" name="plan" value="monthly">
                        <button type="submit" class="btn btn--primary">
                            {{ $hasActiveSubscription ? 'Add 1 Month' : 'Buy Monthly' }}
                        </button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="btn btn--primary">Login to Subscribe</a>
                @endauth
            </div>
        </div>

        <!-- Yearly Tier -->
        <div class="pricing-card pricing-card--featured {{ $hasPurchasedYearly && $hasActiveSubscription ? 'pricing-card--current' : '' }}">
            @if($hasPurchasedYearly && $hasActiveSubscription)
                <div class="pricing-card-badge pricing-card-badge--green">Active</div>
            @else
                <div class="pricing-card-badge">Best Value</div>
            @endif
            <div class="pricing-card-header">
                <h2>Yearly</h2>
                <div class="pricing-card-price">
                    <span class="price">{{ $prices['yearly'] }}</span>
                    <span class="currency">EUR</span>
                    <span class="period">/year</span>
                </div>
                <div class="pricing-card-savings">
                    Save {{ ($prices['monthly'] * 12) - $prices['yearly'] }} EUR/year
                </div>
            </div>
            <ul class="pricing-card-features">
                <li><strong>Unlimited</strong> galleries</li>
                <li><strong>Unlimited</strong> pictures per gallery</li>
                <li>Public gallery links</li>
                <li>Client photo selection</li>
                <li>Order export</li>
                <li>Priority support</li>
            </ul>
            <div class="pricing-card-action">
                @auth
                    <form action="{{ route('subscription.checkout') }}" method="POST">
                        @csrf
                        <input type="hidden" name="plan" value="yearly">
                        <button type="submit" class="btn btn--primary">
                            {{ $hasActiveSubscription ? 'Add 1 Year' : 'Buy Yearly' }}
                        </button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="btn btn--primary">Login to Subscribe</a>
                @endauth
            </div>
        </div>
    </div>

    <div class="pricing-footer">
        @auth
            <a href="{{ route('dashboard') }}" class="btn btn--text">Back to Dashboard</a>
        @else
            <a href="{{ route('login') }}" class="btn btn--text">Already have an account? Login</a>
        @endauth
    </div>
</div>
@endsection
