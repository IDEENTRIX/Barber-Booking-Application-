@extends('layouts.client')

@section('title', 'Account Settings — BarberBook')

@section('content')
<div style="display: grid; gap: 20px; max-width: 560px; margin: 0 auto;">
    <div class="card">
        <div class="eyebrow" style="margin-bottom: 10px;">Profile</div>
        <h1 class="serif" style="margin: 0 0 20px; font-size: 2.3rem; line-height: 1;">Account settings</h1>
        @if($errors->any())
            <div class="alert alert-error" role="alert">
                @foreach($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif
        <form method="POST" action="{{ route('web.account.update') }}">
            @csrf
            @method('PATCH')
            <div style="margin-bottom: 14px;">
                <label for="name">Full name</label>
                <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required>
            </div>
            <div style="margin-bottom: 14px;">
                <label for="phone_e164">Mobile phone</label>
                <input id="phone_e164" name="phone_e164" type="tel" value="{{ old('phone_e164', $user->phone_e164) }}" placeholder="e.g. 8887779990 or +15551234567" required autocomplete="tel">
            </div>
            <div style="margin-bottom: 14px;">
                <label for="preferred_timezone">Time zone (IANA)</label>
                <input id="preferred_timezone" name="preferred_timezone" type="text" value="{{ old('preferred_timezone', $user->preferred_timezone) }}" required>
            </div>
            <div style="margin-bottom: 18px;">
                <label style="font-family: var(--font-sans); text-transform: none; letter-spacing: 0; font-size: 0.9rem; color: var(--ink-soft); font-weight: 400; display: flex; gap: 10px; align-items: center;">
                    <input type="checkbox" name="sms_opt_in" value="1" @checked(old('sms_opt_in', $user->sms_opt_in)) style="width: auto; min-height: auto;">
                    Receive SMS booking confirmations and reminders
                </label>
            </div>
            <button class="btn btn-primary" type="submit">Save changes</button>
        </form>
    </div>

    <div class="card">
        <div class="mono" style="font-size: 0.68rem; text-transform: uppercase; letter-spacing: 0.12em; color: var(--fade-ink-muted); margin-bottom: 6px;">Session</div>
        <h2 class="serif" style="margin: 0 0 8px; font-size: 1.8rem;">Sign out</h2>
        <p class="muted" style="font-size: 0.9rem; margin: 0 0 16px;">
            Sign out of your client session on this browser. Your Barber Studio and Admin sessions stay separate.
        </p>
        <form method="POST" action="{{ route('web.logout') }}">
            @csrf
            <button class="fade-btn fade-btn-secondary" type="submit" style="min-height: 48px;">Sign out of Client Portal</button>
        </form>
    </div>

    <div class="card" style="border-color: var(--accent);">
        <div class="mono" style="font-size: 0.68rem; text-transform: uppercase; letter-spacing: 0.12em; color: var(--accent); margin-bottom: 6px;">Danger Zone</div>
        <h2 class="serif" style="margin: 0 0 8px; font-size: 1.8rem; color: var(--accent-deep);">Delete account</h2>
        <p class="muted" style="font-size: 0.9rem; margin: 0 0 16px;">
            This permanently anonymizes your profile, revokes active sessions and tokens, and signs you out.
        </p>
        <form method="POST" action="{{ route('web.account.delete') }}">
            @csrf
            @method('DELETE')
            <div style="margin-bottom: 14px;">
                <label for="current_password">Confirm current password</label>
                <input id="current_password" name="current_password" type="password" required autocomplete="current-password">
            </div>
            <button class="btn btn-danger" type="submit">Delete my account</button>
        </form>
    </div>
</div>
@endsection
