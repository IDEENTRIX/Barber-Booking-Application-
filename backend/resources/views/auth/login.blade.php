@extends('layouts.client')

@section('title', 'Sign in — BarberBook')

@section('content')
<div class="card" style="max-width: 440px; margin: 0 auto;">
    <h1 style="margin-top: 0;">Sign in</h1>
    <form method="POST" action="{{ route('web.login.post') }}">
        @csrf
        @if($errors->any())
            <div class="alert alert-error" role="alert">{{ $errors->first() }}</div>
        @endif
        <div style="margin-bottom: 12px;">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email">
        </div>
        <div style="margin-bottom: 16px;">
            <label for="password">Password</label>
            <input id="password" name="password" type="password" required autocomplete="current-password">
        </div>
        <button class="btn btn-primary" type="submit" style="width: 100%;">Sign in</button>
    </form>
    <p class="muted" style="margin-top: 16px; font-size: 0.9rem;">
        <a href="{{ route('password.request') }}">Forgot password?</a>
        &middot;
        New here? <a href="{{ route('web.register') }}">Create a client account</a>.
    </p>
</div>
@endsection
