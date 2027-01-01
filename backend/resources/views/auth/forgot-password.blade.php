@extends('layouts.client')

@section('title', 'Forgot Password — BarberBook')

@section('content')
<div class="pass-card" style="max-width: 440px; margin: 28px auto;">
    <div class="mono" style="font-size: 0.68rem; text-transform: uppercase; letter-spacing: 0.14em; color: var(--accent); margin-bottom: 6px;">Account Recovery</div>
    <h1 class="serif" style="margin: 0 0 10px; font-size: 2.3rem; line-height: 1;">Forgot password</h1>
    <p class="muted" style="margin: 0 0 20px; font-size: 0.92rem;">Enter your email address and we will send a password reset link if an account exists.</p>
    <form method="POST" action="{{ route('password.email') }}">
        @csrf
        @if($errors->any())
            <div class="alert alert-error" role="alert">{{ $errors->first() }}</div>
        @endif
        <div style="margin-bottom: 18px;">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email">
        </div>
        <button class="btn btn-primary" type="submit" style="width: 100%; min-height: 48px;">Send reset link &rarr;</button>
    </form>
</div>
@endsection
