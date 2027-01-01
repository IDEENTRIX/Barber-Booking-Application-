@extends('layouts.client')

@section('title', "Barbershops in {$cityName} — BarberBook")
@section('meta_description', "Browse and book premier barbershops in {$cityName}. Fades, waves, beard trims, and classic shaves.")

@section('content')
    <nav aria-label="Breadcrumb" class="mono" style="font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.1em; color: var(--ink-mute); margin-bottom: 18px; display: flex; align-items: center; gap: 8px;">
        <a href="{{ route('shops.index') }}" style="text-decoration: none; color: var(--ink-mute);">Directory</a>
        <span>/</span>
        <span style="color: var(--ink);">{{ $cityName }}</span>
    </nav>

    <div class="section-head" style="margin-bottom: 32px;">
        <div>
            <div class="eyebrow" style="margin-bottom: 10px;">City Edition</div>
            <h1 class="serif" style="margin: 0; font-size: clamp(2.4rem, 4.4vw, 3.6rem); line-height: 0.98;">Barbershops in <em>{{ $cityName }}</em></h1>
        </div>
        <p class="mono muted" style="margin: 0; font-size: 0.74rem; text-transform: uppercase; letter-spacing: 0.1em;">
            {{ $shops->total() }} {{ \Illuminate\Support\Str::plural('atelier', $shops->total()) }} listed
        </p>
    </div>

    @if($shops->isEmpty())
        <div class="card" style="text-align: center; padding: 56px 24px;">
            <h2 class="serif" style="margin: 0 0 8px; font-size: 1.9rem;">No ateliers in {{ $cityName }} yet</h2>
            <p class="muted" style="margin: 0 0 22px;">Browse verified barbershops across all active cities.</p>
            <a class="btn btn-primary" href="{{ route('shops.index') }}">Explore full directory &rarr;</a>
        </div>
    @else
        <div class="grid">
            @foreach($shops as $shop)
                <article class="shop-card">
                    <div class="shop-card-img">
                        <span class="tag-mono">{{ $shop->city }}</span>
                        <span class="tag-mono" style="background: rgba(18, 17, 15, 0.85); color: #f4f1ea; border-color: #12110f;">
                            Open Booking
                        </span>
                    </div>
                    <div class="shop-card-body">
                        <h2 class="serif" style="margin: 0 0 6px; font-size: 1.7rem; line-height: 1.05;">
                            <a href="{{ route('shops.show', $shop->slug) }}" style="color: var(--ink); text-decoration: none;">
                                {{ $shop->name }}
                            </a>
                        </h2>
                        <p class="muted" style="margin: 0 0 18px; font-size: 0.9rem;">{{ $shop->address_line1 }}, {{ $shop->city }}</p>
                        <div class="card-foot">
                            <span class="mono muted" style="font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.08em;">{{ $shop->timezone }}</span>
                            <a class="btn btn-primary" href="{{ route('shops.show', $shop->slug) }}" style="min-height: 40px; padding: 0 16px; font-size: 0.8rem;">Reserve &rarr;</a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
        <div style="margin-top: 28px;">{{ $shops->links() }}</div>
    @endif
@endsection
