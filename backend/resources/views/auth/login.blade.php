@extends('layouts.client')

@section('title', 'Sign in — BarberBook')

@section('content')
<div class="pass-card" style="max-width: 440px; margin: 28px auto;">
    <div class="mono" style="font-size: 0.68rem; text-transform: uppercase; letter-spacing: 0.14em; color: var(--accent); margin-bottom: 6px;">Client Portal</div>
    <h1 class="serif" style="margin: 0 0 20px; font-size: 2.4rem; line-height: 1;">Sign in</h1>
    <form method="POST" action="{{ route('web.login.post') }}">
        @csrf
        @if($errors->any())
            <div class="alert alert-error" role="alert">{{ $errors->first() }}</div>
        @endif
        <div style="margin-bottom: 14px;">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email">
        </div>
        <div style="margin-bottom: 18px;">
            <label for="password">Password</label>
            <input id="password" name="password" type="password" required autocomplete="current-password">
        </div>
        <button class="btn btn-primary" type="submit" style="width: 100%; min-height: 48px;">Sign in &rarr;</button>
    </form>
    <p class="muted" style="margin: 18px 0 0; font-size: 0.88rem; padding-top: 14px; border-top: 1px solid var(--rule);">
        <a href="{{ route('password.request') }}">Forgot password?</a>
        &middot;
        New here? <a href="{{ route('web.register') }}" style="color: var(--accent-deep); font-weight: 500;">Create a client account</a>.
    </p>
</div>
@endsection
