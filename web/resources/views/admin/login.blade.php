@extends('layouts.auth')

@section('title', 'Admin login')

@section('content')
<form action="{{ route('adminportal.login') }}" method="POST" class="auth-form">
    @csrf

    <div class="form-group">
        <label for="username" class="form-label">Username</label>
        <input type="text" id="username" name="username" class="form-input @error('username') is-invalid @enderror"
               value="{{ old('username') }}" required autofocus autocomplete="username">
        @error('username')
            <span class="form-error" role="alert">{{ $message }}</span>
        @enderror
    </div>

    <div class="form-group">
        <label for="password" class="form-label">Password</label>
        <input type="password" id="password" name="password" class="form-input" required autocomplete="current-password">
    </div>

    <button type="submit" class="btn btn-primary btn-block">Sign in to admin</button>
</form>
@endsection
