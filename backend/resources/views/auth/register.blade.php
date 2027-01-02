@extends('layouts.client')

@section('title', 'Create account — BarberBook')

@section('content')
<div class="pass-card" style="max-width: 480px; margin: 24px auto;">
    <div class="mono" style="font-size: 0.68rem; text-transform: uppercase; letter-spacing: 0.14em; color: var(--accent); margin-bottom: 6px;">Membership</div>
    <h1 class="serif" style="margin: 0 0 20px; font-size: 2.3rem; line-height: 1;">Create a client account</h1>
    <form method="POST" action="{{ route('web.register.post') }}">
        @csrf
        @if($errors->any())
            <div class="alert alert-error" role="alert">
                @foreach($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif
        <div style="margin-bottom: 14px;">
            <label for="name">Full name</label>
            <input id="name" name="name" type="text" value="{{ old('name') }}" required>
        </div>
        <div style="margin-bottom: 14px;">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email">
        </div>
        <div style="margin-bottom: 14px;">
            <label for="phone_e164">Mobile phone</label>
            <input id="phone_e164" name="phone_e164" type="tel" value="{{ old('phone_e164') }}" placeholder="e.g. 8887779990 or +15551234567" required autocomplete="tel">
            <div style="font-size: 0.78rem; color: var(--fade-ink-muted); margin-top: 4px;">
                Enter a 10-digit US number (auto-saved with <code>+1</code>) or an international number starting with <code>+</code>.
            </div>
        </div>
        <div style="margin-bottom: 14px;">
            <label for="password">Password</label>
            <input id="password" name="password" type="password" required autocomplete="new-password">
        </div>
        <div style="margin-bottom: 14px;">
            <label for="password_confirmation">Confirm password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password">
        </div>
        <div style="margin-bottom: 18px;">
            <label style="font-family: var(--font-sans); text-transform: none; letter-spacing: 0; font-size: 0.88rem; color: var(--ink-soft); font-weight: 400; display: flex; gap: 10px; align-items: center;">
                <input type="checkbox" name="sms_opt_in" value="1" checked style="width: auto; min-height: auto;">
                Send SMS appointment confirmations and reminders
            </label>
        </div>
        <button class="btn btn-primary" type="submit" style="width: 100%; min-height: 48px;">Create account &rarr;</button>
    </form>
</div>
@endsection
