@extends('layouts.client')

@section('title', 'Forgot Password — BarberBook')

@section('content')
<div class="card" style="max-width: 440px; margin: 0 auto;">
    <h1 style="margin-top: 0;">Forgot password</h1>
    <p class="muted">Enter your email address and we will send a password reset link if an account exists.</p>
    <form method="POST" action="{{ route('password.email') }}">
        @csrf
        @if($errors->any())
            <div class="alert alert-error" role="alert">{{ $errors->first() }}</div>
        @endif
        <div style="margin-bottom: 16px;">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email">
        </div>
        <button class="btn btn-primary" type="submit" style="width: 100%;">Send reset link</button>
    </form>
</div>
@endsection
