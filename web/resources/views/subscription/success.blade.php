@extends('layouts.app')

@section('title', 'Payment Successful')

@section('content')
<div class="success-page">
    <div class="success-icon">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
    </div>
    <h1>Payment Successful!</h1>
    <p>Thank you for subscribing. Your account has been upgraded.</p>
    <p class="success-note">You now have unlimited galleries and pictures.</p>
    <a href="{{ route('dashboard') }}" class="btn btn--primary">Go to Dashboard</a>
</div>
@endsection
