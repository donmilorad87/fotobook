@extends('layouts.auth')

@section('title', 'Forgot password')

@section('content')
<section class="auth-message" aria-labelledby="forgot-password-title">
    <h2 id="forgot-password-title">Forgot your password?</h2>
    <p>Enter your email address and we will send you a link to choose a new one.</p>
</section>

<form method="POST" action="{{ route('password.email') }}" class="auth-form">
    @csrf

    <div class="form-group">
        <label for="email" class="form-label">Email</label>
        <input type="email" name="email" id="email" class="form-input" value="{{ old('email') }}" required autofocus autocomplete="email">
        @error('email')
            <p class="form-error" role="alert">{{ $message }}</p>
        @enderror
    </div>

    <button type="submit" class="btn btn-primary">Send reset link</button>
</form>

<div class="auth-links">
    <p>Remembered it? <a href="{{ route('login') }}">Back to login</a></p>
</div>
@endsection
