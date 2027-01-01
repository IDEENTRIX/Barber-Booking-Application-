@extends('layouts.client')

@section('title', 'Access Denied — BarberBook')

@section('content')
<div class="pass-card" style="max-width: 540px; margin: 48px auto; text-align: center;">
    <div class="mono" style="font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.14em; color: var(--accent); margin-bottom: 10px;">HTTP 403 &middot; Restricted Area</div>
    <h1 class="serif" style="margin: 0 0 12px; font-size: 2.6rem; line-height: 1;">Access Denied</h1>
    @auth
        <p style="color: var(--ink-soft); margin: 0 0 24px;">
            You are currently signed in as <strong style="color: var(--ink);">{{ auth()->user()->email }}</strong>
            (role: <strong style="color: var(--ink);">{{ auth()->user()->role->label() }}</strong>), which does not have permission to open this dashboard.
        </p>
        <div style="display: flex; gap: 12px; justify-content: center; flex-wrap: wrap;">
            <form method="POST" action="{{ route('web.logout') }}">
                @csrf
                <button type="submit" class="btn btn-primary">Sign out &amp; switch account</button>
            </form>
            @if(auth()->user()->role->canAccessBarberDashboard())
                <a class="btn btn-outline" href="/barber">Go to Barber Studio</a>
            @endif
            @if(auth()->user()->isAdmin())
                <a class="btn btn-outline" href="/admin">Go to Admin Dashboard</a>
            @endif
            <a class="btn btn-outline" href="{{ route('shops.index') }}">Directory</a>
        </div>
    @else
        <p style="color: var(--ink-soft); margin: 0 0 24px;">Please sign in with an authorized account to access this page.</p>
        <div style="display: flex; gap: 12px; justify-content: center; flex-wrap: wrap;">
            <a class="btn btn-primary" href="{{ route('web.login') }}">Client Login</a>
            <a class="btn btn-outline" href="/barber/login">Barber Studio</a>
            <a class="btn btn-outline" href="/admin/login">Admin Dashboard</a>
        </div>
    @endauth
</div>
@endsection
