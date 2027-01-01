@extends('layouts.client')

@section('title', 'Reset Password — BarberBook')

@section('content')
<div class="pass-card" style="max-width: 440px; margin: 28px auto;">
    <div class="mono" style="font-size: 0.68rem; text-transform: uppercase; letter-spacing: 0.14em; color: var(--accent); margin-bottom: 6px;">Security</div>
    <h1 class="serif" style="margin: 0 0 20px; font-size: 2.3rem; line-height: 1;">Set a new password</h1>
    <form method="POST" action="{{ route('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        @if($errors->any())
            <div class="alert alert-error" role="alert">
                @foreach($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif
        <div style="margin-bottom: 14px;">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email', $email) }}" required autocomplete="email">
        </div>
        <div style="margin-bottom: 14px;">
            <label for="password">New password</label>
            <input id="password" name="password" type="password" required autocomplete="new-password">
        </div>
        <div style="margin-bottom: 18px;">
            <label for="password_confirmation">Confirm new password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password">
        </div>
        <button class="btn btn-primary" type="submit" style="width: 100%; min-height: 48px;">Reset password &rarr;</button>
    </form>
</div>
@endsection
