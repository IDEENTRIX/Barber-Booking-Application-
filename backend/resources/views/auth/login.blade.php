@extends('layouts.client')

@section('title', 'Client Sign In — BarberBook')

@section('content')
<div class="card" style="max-width: 440px; margin: 28px auto; border-radius: 3px; border-color: var(--fade-border-strong); box-shadow: none;">
    <div style="font-size: 0.72rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.1em; color: var(--fade-primary); margin-bottom: 6px;">
        Client Portal
    </div>
    <h1 class="fade-display" style="margin: 0 0 6px; font-size: 2.8rem; font-weight: 800; line-height: 0.95; color: var(--fade-ink);">
        SIGN IN
    </h1>
    <p style="margin: 0 0 20px; font-size: 0.9rem; color: var(--fade-ink-muted);">
        View your bookings, reschedule before cut-off, or manage SMS reminders.
    </p>

    <form method="POST" action="{{ route('web.login.post') }}">
        @csrf
        @if($errors->any())
            <div class="alert alert-error" role="alert" style="border-radius: 3px;">
                {{ $errors->first() }}
            </div>
        @endif
        <div style="margin-bottom: 14px;">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email" placeholder="you@example.com">
        </div>
        <div style="margin-bottom: 18px;">
            <label for="password">Password</label>
            <input id="password" name="password" type="password" required autocomplete="current-password" placeholder="Enter your password">
        </div>
        <button class="fade-btn fade-btn-primary" type="submit" style="width: 100%; min-height: 48px;">
            Sign in to Client Portal
        </button>
    </form>

    @if(app()->isLocal())
        <div style="margin-top: 16px; padding: 12px 14px; background: var(--fade-surface-subtle); border: 1px solid var(--fade-border); border-radius: 3px; font-size: 0.8rem; color: var(--fade-ink-muted);">
            <strong style="color: var(--fade-ink); display: block; margin-bottom: 2px;">Local demo client account</strong>
            Email: <code style="color: var(--fade-ink);">client@barberbook.local</code><br>
            Password: <code style="color: var(--fade-ink);">DemoPass123!</code>
        </div>
    @endif

    <p class="muted" style="margin: 18px 0 0; font-size: 0.86rem; padding-top: 14px; border-top: 1px solid var(--fade-border);">
        <a href="{{ route('password.request') }}">Forgot password?</a>
        &middot;
        New here? <a href="{{ route('web.register') }}" style="color: var(--fade-primary); font-weight: 600;">Create a client account</a>
    </p>
</div>
@endsection
