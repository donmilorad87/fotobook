@extends('layouts.auth')

@section('title', 'Verify your email')

@section('content')
<section class="auth-message" aria-labelledby="verify-email-title">
    <h2 id="verify-email-title">Check your inbox</h2>
    <p>
        We sent a verification link to <strong>{{ $email }}</strong>.
        Open it to activate your account.
    </p>

    <form method="POST" action="{{ route('verification.send') }}" class="auth-form">
        @csrf
        <button type="submit" class="btn btn-primary">Send the email again</button>
    </form>
</section>

<div class="auth-links">
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <p>Wrong account? <button type="submit" class="auth-link-button">Log out</button></p>
    </form>
</div>
@endsection
