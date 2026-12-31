@extends('layouts.client')

@section('title', "Barbershops in {$cityName} — BarberBook")
@section('meta_description', "Browse and book premier barbershops in {$cityName}. Fades, waves, beard trims, and classic shaves.")

@section('content')
    <div style="margin-bottom: 24px;">
        <div class="hero-eyebrow">{{ $cityName }}</div>
        <h1 style="margin: 0 0 6px; font-size: 2.2rem;">Barbershops in {{ $cityName }}</h1>
        <p class="muted" style="margin: 0;">Verified shops with transparent deposits and live chair availability.</p>
    </div>

    @if($shops->isEmpty())
        <div class="card" style="text-align: center; padding: 48px 24px;">
            <p class="muted">No published barbershops in {{ $cityName }} yet.</p>
            <a class="btn btn-primary" href="{{ route('shops.index') }}">Explore all shops</a>
        </div>
    @else
        <div class="grid">
            @foreach($shops as $shop)
                <article class="card card-hover shop-card">
                    <div class="shop-card-media">
                        <span class="badge-city">{{ $shop->city }}</span>
                    </div>
                    <div class="shop-card-body">
                        <h2 class="serif" style="margin: 0 0 6px; font-size: 1.25rem;">
                            <a href="{{ route('shops.show', $shop->slug) }}" style="color: var(--text); text-decoration: none;">
                                {{ $shop->name }}
                            </a>
                        </h2>
                        <p class="muted" style="margin: 0 0 14px; font-size: 0.9rem;">{{ $shop->address_line1 }}, {{ $shop->city }}</p>
                        <a class="btn btn-primary" href="{{ route('shops.show', $shop->slug) }}" style="margin-top: auto; width: 100%;">View Services &amp; Book</a>
                    </div>
                </article>
            @endforeach
        </div>
        <div style="margin-top: 24px;">{{ $shops->links() }}</div>
    @endif
@endsection
