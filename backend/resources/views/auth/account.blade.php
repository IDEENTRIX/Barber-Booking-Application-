@extends('layouts.client')

@section('title', 'Account Settings — BarberBook')

@section('content')
<div style="display: grid; gap: 20px; max-width: 560px; margin: 0 auto;">
    <div class="card">
        <h1 style="margin-top: 0;">Account settings</h1>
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
            <div style="margin-bottom: 12px;">
                <label for="name">Full name</label>
                <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required>
            </div>
            <div style="margin-bottom: 12px;">
                <label for="phone_e164">Mobile phone (E.164)</label>
                <input id="phone_e164" name="phone_e164" type="tel" value="{{ old('phone_e164', $user->phone_e164) }}" required>
            </div>
            <div style="margin-bottom: 12px;">
                <label for="preferred_timezone">Time zone (IANA)</label>
                <input id="preferred_timezone" name="preferred_timezone" type="text" value="{{ old('preferred_timezone', $user->preferred_timezone) }}" required>
            </div>
            <div style="margin-bottom: 16px;">
                <label style="font-weight: 400; display: flex; gap: 8px; align-items: center;">
                    <input type="checkbox" name="sms_opt_in" value="1" @checked(old('sms_opt_in', $user->sms_opt_in)) style="width: auto; min-height: auto;">
                    Receive SMS booking confirmations and reminders
                </label>
            </div>
            <button class="btn btn-primary" type="submit">Save changes</button>
        </form>
    </div>

    <div class="card" style="border-color: #fecaca;">
        <h2 style="margin-top: 0; color: var(--danger);">Delete account</h2>
        <p class="muted" style="font-size: 0.9rem;">
            This permanently anonymizes your profile, revokes active sessions and tokens, and signs you out.
        </p>
        <form method="POST" action="{{ route('web.account.delete') }}">
            @csrf
            @method('DELETE')
            <div style="margin-bottom: 12px;">
                <label for="current_password">Confirm current password</label>
                <input id="current_password" name="current_password" type="password" required autocomplete="current-password">
            </div>
            <button class="btn btn-danger" type="submit">Delete my account</button>
        </form>
    </div>
</div>
@endsection
