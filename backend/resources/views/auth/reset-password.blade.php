@extends('layouts.client')

@section('title', 'Reset Password — BarberBook')

@section('content')
<div class="card" style="max-width: 440px; margin: 0 auto;">
    <h1 style="margin-top: 0;">Set a new password</h1>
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
        <div style="margin-bottom: 12px;">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email', $email) }}" required autocomplete="email">
        </div>
        <div style="margin-bottom: 12px;">
            <label for="password">New password</label>
            <input id="password" name="password" type="password" required autocomplete="new-password">
        </div>
        <div style="margin-bottom: 16px;">
            <label for="password_confirmation">Confirm new password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password">
        </div>
        <button class="btn btn-primary" type="submit" style="width: 100%;">Reset password</button>
    </form>
</div>
@endsection
