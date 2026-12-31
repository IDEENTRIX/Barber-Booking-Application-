@extends('layouts.client')

@section('title', 'Access Denied — BarberBook')

@section('content')
<div class="card" style="max-width: 540px; margin: 40px auto; text-align: center;">
    <h1 style="margin-top: 0;">403 — Access Denied</h1>
    @auth
        <p class="muted">
            You are currently signed in as <strong>{{ auth()->user()->email }}</strong>
            (role: <strong>{{ auth()->user()->role->label() }}</strong>), which does not have permission to open this dashboard.
        </p>
        <div style="display: flex; gap: 12px; justify-content: center; flex-wrap: wrap; margin-top: 20px;">
            <form method="POST" action="{{ route('web.logout') }}">
                @csrf
                <button type="submit" class="btn btn-primary">Sign out &amp; switch account</button>
            </form>
            @if(auth()->user()->role->canAccessBarberDashboard())
                <a class="btn btn-outline" href="/barber">Go to Barber Dashboard</a>
            @endif
            @if(auth()->user()->isAdmin())
                <a class="btn btn-outline" href="/admin">Go to Admin Dashboard</a>
            @endif
            <a class="btn btn-outline" href="{{ route('shops.index') }}">Home</a>
        </div>
    @else
        <p class="muted">Please sign in with an authorized account to access this page.</p>
        <div style="display: flex; gap: 12px; justify-content: center; flex-wrap: wrap; margin-top: 20px;">
            <a class="btn btn-primary" href="{{ route('web.login') }}">Client Login</a>
            <a class="btn btn-outline" href="/barber/login">Barber Dashboard</a>
            <a class="btn btn-outline" href="/admin/login">Admin Dashboard</a>
        </div>
    @endauth
</div>
@endsection
