@extends('layouts.client')

@section('title', 'Create account — BarberBook')

@section('content')
<div class="card" style="max-width: 480px; margin: 0 auto;">
    <h1 style="margin-top: 0;">Create a client account</h1>
    <form method="POST" action="{{ route('web.register.post') }}">
        @csrf
        @if($errors->any())
            <div class="alert alert-error" role="alert">
                @foreach($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif
        <div style="margin-bottom: 12px;">
            <label for="name">Full name</label>
            <input id="name" name="name" type="text" value="{{ old('name') }}" required>
        </div>
        <div style="margin-bottom: 12px;">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email">
        </div>
        <div style="margin-bottom: 12px;">
            <label for="phone_e164">Mobile phone (E.164, e.g. +15551234567)</label>
            <input id="phone_e164" name="phone_e164" type="tel" value="{{ old('phone_e164') }}" required>
        </div>
        <div style="margin-bottom: 12px;">
            <label for="password">Password</label>
            <input id="password" name="password" type="password" required autocomplete="new-password">
        </div>
        <div style="margin-bottom: 12px;">
            <label for="password_confirmation">Confirm password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password">
        </div>
        <div style="margin-bottom: 16px;">
            <label style="font-weight: 400; display: flex; gap: 8px; align-items: center;">
                <input type="checkbox" name="sms_opt_in" value="1" checked style="width: auto; min-height: auto;">
                Send SMS appointment confirmations and reminders
            </label>
        </div>
        <button class="btn btn-primary" type="submit" style="width: 100%;">Create account</button>
    </form>
</div>
@endsection
