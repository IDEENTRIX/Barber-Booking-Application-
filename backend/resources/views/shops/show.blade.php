@extends('layouts.client')

@section('title', "{$shop->name} — {$shop->city} Barber | BarberBook")
@section('meta_description', $shop->description ?: "Book services online at {$shop->name} in {$shop->city}.")
@section('og_type', 'business.business')

@push('head')
@php
    $structuredData = [
        '@context' => 'https://schema.org',
        '@type' => 'BarberShop',
        'name' => $shop->name,
        'url' => route('shops.show', $shop->slug),
        'description' => $shop->description,
        'address' => [
            '@type' => 'PostalAddress',
            'streetAddress' => $shop->address_line1,
            'addressLocality' => $shop->city,
            'addressRegion' => $shop->region,
            'postalCode' => $shop->postal_code,
            'addressCountry' => $shop->country_code,
        ],
    ];
    if ($shop->latitude !== null && $shop->longitude !== null) {
        $structuredData['geo'] = [
            '@type' => 'GeoCoordinates',
            'latitude' => (float) $shop->latitude,
            'longitude' => (float) $shop->longitude,
        ];
    }
@endphp
<script type="application/ld+json">{!! json_encode($structuredData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES) !!}</script>
@if(config('services.stripe.key'))
<script src="https://js.stripe.com/v3/" async></script>
@endif
@endpush

@section('content')
    <p class="muted" style="margin-top: 0; font-size: 0.88rem;">
        <a href="{{ route('shops.index') }}" style="color: var(--muted); text-decoration: none;">Explore</a>
        <span style="margin: 0 6px;">/</span>
        <a href="{{ route('shops.city', \Illuminate\Support\Str::slug($shop->city)) }}" style="color: var(--muted); text-decoration: none;">{{ $shop->city }}</a>
        <span style="margin: 0 6px;">/</span>
        <span style="color: var(--text);">{{ $shop->name }}</span>
    </p>

    <section class="hero" style="padding: 40px 36px; margin-bottom: 24px; background: linear-gradient(105deg, rgba(11,11,14,0.92), rgba(11,11,14,0.6)), url('/images/shop-fade.jpg') center/cover no-repeat;">
        <div class="hero-eyebrow">{{ $shop->city }}{{ $shop->region ? ', '.$shop->region : '' }}</div>
        <h1 style="font-size: clamp(1.9rem, 3.6vw, 2.8rem); margin-bottom: 8px;">{{ $shop->name }}</h1>
        <p style="margin-bottom: 14px; font-size: 0.98rem;">
            {{ $shop->address_line1 }}, {{ $shop->city }}{{ $shop->region ? ', '.$shop->region : '' }} {{ $shop->postal_code }}
            · {{ $shop->timezone }}
        </p>
        @if($shop->specialties->isNotEmpty())
            <div>
                @foreach($shop->specialties as $spec)
                    <span class="chip chip-active" style="cursor: default;">{{ $spec->name }}</span>
                @endforeach
            </div>
        @endif
    </section>

    <div style="display: grid; gap: 24px; grid-template-columns: repeat(auto-fit, minmax(330px, 1fr)); align-items: start;">
        <div style="display: grid; gap: 20px;">
            @if($shop->description)
                <div class="card">
                    <h2 style="margin: 0 0 8px; font-size: 1.35rem;">About the Shop</h2>
                    <p class="muted" style="margin: 0;">{{ $shop->description }}</p>
                </div>
            @endif

            <div class="card">
                <h2 style="margin: 0 0 12px; font-size: 1.35rem;">Services &amp; Deposits</h2>
                @forelse($shop->services as $svc)
                    <div style="padding: 16px 0; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; gap: 14px;">
                        <div>
                            <strong style="font-size: 1rem; color: var(--text);">{{ $svc->name }}</strong>
                            @if($svc->description)
                                <div class="muted" style="font-size: 0.85rem; margin-top: 2px;">{{ $svc->description }}</div>
                            @endif
                            <div class="muted" style="font-size: 0.82rem; margin-top: 4px;">
                                {{ $svc->duration_minutes }} min · Deposit
                                <span style="color: var(--accent); font-weight: 600;">{{ \App\Support\MoneyFormatter::format($svc->deposit_minor, $svc->currency_code) }}</span>
                            </div>
                        </div>
                        <div style="text-align: right; white-space: nowrap;">
                            <strong class="serif" style="font-size: 1.25rem; color: var(--accent);">
                                {{ \App\Support\MoneyFormatter::format($svc->price_minor, $svc->currency_code) }}
                            </strong>
                        </div>
                    </div>
                @empty
                    <p class="muted">No active services listed yet.</p>
                @endforelse
            </div>

            @if($shop->hours->isNotEmpty())
                @php
                    $dayNames = [0 => 'Sunday', 1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday'];
                @endphp
                <div class="card">
                    <h2 style="margin: 0 0 12px; font-size: 1.35rem;">Opening Hours</h2>
                    @foreach($shop->hours as $hour)
                        <div style="display: flex; justify-content: space-between; padding: 7px 0; border-bottom: 1px solid var(--border); font-size: 0.9rem;">
                            <span class="muted">{{ $dayNames[$hour->day_of_week] ?? '' }}</span>
                            @if($hour->is_closed)
                                <span class="muted">Closed</span>
                            @else
                                <span>{{ substr((string) $hour->open_time, 0, 5) }} – {{ substr((string) $hour->close_time, 0, 5) }}</span>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <div style="position: sticky; top: 88px;">
            <livewire:booking-flow :shop="$shop" />
        </div>
    </div>
@endsection
