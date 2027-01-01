@extends('layouts.client')

@section('title', 'Access Denied — BarberBook')

@section('content')
@php
    $isBarberPath = request()->is('barber*');
    $isAdminPath = request()->is('admin*');
    $guardName = $isAdminPath ? 'admin' : ($isBarberPath ? 'barber' : 'web');
    $activeUser = auth($guardName)->user() ?? auth()->user();
    $logoutAction = $isAdminPath ? '/admin/logout' : ($isBarberPath ? '/barber/logout' : route('web.logout'));
@endphp
<div class="pass-card" style="max-width: 540px; margin: 48px auto; text-align: center;">
    <div class="mono" style="font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.14em; color: var(--accent); margin-bottom: 10px;">HTTP 403 &middot; Restricted Area</div>
    <h1 class="serif" style="margin: 0 0 12px; font-size: 2.6rem; line-height: 1;">Access Denied</h1>
    @if($activeUser)
        <p style="color: var(--ink-soft); margin: 0 0 24px;">
            You are currently signed in to this portal as <strong style="color: var(--ink);">{{ $activeUser->email }}</strong>
            (role: <strong style="color: var(--ink);">{{ $activeUser->role->label() }}</strong>), which does not have permission to open this dashboard.
        </p>
        <div style="display: flex; gap: 12px; justify-content: center; flex-wrap: wrap;">
            <form method="POST" action="{{ $logoutAction }}">
                @csrf
                <button type="submit" class="btn btn-primary">Sign out &amp; switch account</button>
            </form>
            @if($activeUser->role->canAccessBarberDashboard())
                <a class="btn btn-outline" href="/barber">Go to Barber Studio</a>
            @endif
            @if($activeUser->isAdmin())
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
    @endif
</div>
@endsection
