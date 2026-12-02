@extends('layouts.auth')

@section('title', 'Choose a new password')

@section('content')
<form method="POST" action="{{ route('password.update') }}" class="auth-form">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">

    <div class="form-group">
        <label for="email" class="form-label">Email</label>
        <input type="email" name="email" id="email" class="form-input" value="{{ old('email', $email) }}" required autocomplete="email">
        @error('email')
            <p class="form-error" role="alert">{{ $message }}</p>
        @enderror
    </div>

    <div class="form-group">
        <label for="password" class="form-label">New password</label>
        <input type="password" name="password" id="password" class="form-input" required autofocus autocomplete="new-password" minlength="8">
        @error('password')
            <p class="form-error" role="alert">{{ $message }}</p>
        @enderror
    </div>

    <div class="form-group">
        <label for="password_confirmation" class="form-label">Confirm new password</label>
        <input type="password" name="password_confirmation" id="password_confirmation" class="form-input" required autocomplete="new-password" minlength="8">
    </div>

    <button type="submit" class="btn btn-primary">Change password</button>
</form>

<div class="auth-links">
    <p><a href="{{ route('login') }}">Back to login</a></p>
</div>
@endsection
