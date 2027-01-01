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
    <nav aria-label="Breadcrumb" class="mono" style="font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.1em; color: var(--ink-mute); margin-bottom: 18px; display: flex; flex-wrap: wrap; align-items: center; gap: 8px;">
        <a href="{{ route('shops.index') }}" style="text-decoration: none; color: var(--ink-mute);">Directory</a>
        <span>/</span>
        <a href="{{ route('shops.city', \Illuminate\Support\Str::slug($shop->city)) }}" style="text-decoration: none; color: var(--ink-mute);">{{ $shop->city }}</a>
        <span>/</span>
        <span style="color: var(--ink);">{{ $shop->name }}</span>
    </nav>

    <section style="border: 1px solid var(--ink); background: var(--surface); margin-bottom: 32px; display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); overflow: hidden;">
        <div style="padding: 36px 34px; display: flex; flex-direction: column; justify-content: space-between; gap: 22px;">
            <div>
                <div class="eyebrow" style="margin-bottom: 12px;">{{ $shop->city }}{{ $shop->region ? ', '.$shop->region : '' }}</div>
                <h1 class="serif" style="font-size: clamp(2.4rem, 4.4vw, 3.6rem); line-height: 0.98; margin: 0 0 14px;">{{ $shop->name }}</h1>
                <p style="margin: 0; font-size: 0.96rem; color: var(--ink-soft);">
                    {{ $shop->address_line1 }}, {{ $shop->city }}{{ $shop->region ? ', '.$shop->region : '' }} {{ $shop->postal_code }}
                </p>
                <p class="mono" style="margin: 6px 0 0; font-size: 0.72rem; color: var(--ink-mute); text-transform: uppercase; letter-spacing: 0.08em;">
                    Timezone: {{ $shop->timezone }}
                </p>
                <p class="mono" style="margin: 8px 0 0; font-size: 0.72rem; color: var(--forest); text-transform: uppercase; letter-spacing: 0.06em;">
                    @if($shop->free_cancellation_cutoff_minutes === null)
                        Policy: Free cancellation &amp; reschedule anytime before appointment
                    @elseif($shop->free_cancellation_cutoff_minutes === 0)
                        Policy: Deposits are non-refundable on client cancellation
                    @else
                        Policy: Free cancel &amp; reschedule up to {{ round($shop->free_cancellation_cutoff_minutes / 60, 1) }}h before start
                    @endif
                </p>
            </div>

            @if($shop->specialties->isNotEmpty())
                <div style="display: flex; flex-wrap: wrap; gap: 6px;">
                    @foreach($shop->specialties as $spec)
                        <span class="chip chip-active" style="margin: 0; cursor: default;">{{ $spec->name }}</span>
                    @endforeach
                </div>
            @endif
        </div>

        <div style="min-height: 270px; background: url('/images/atelier-station.jpg') center/cover no-repeat, linear-gradient(135deg, #dcd5c6, #bfb5a2); border-left: 1px solid var(--rule); position: relative;">
            <span class="tag-mono" style="position: absolute; top: 16px; right: 16px;">Verified Atelier</span>
        </div>
    </section>

    <div style="display: grid; gap: 32px; grid-template-columns: repeat(auto-fit, minmax(340px, 1fr)); align-items: start;">
        <div style="display: grid; gap: 24px;">
            @if($shop->description)
                <div class="card">
                    <div class="eyebrow" style="margin-bottom: 10px;">Editorial Note</div>
                    <h2 class="serif" style="margin: 0 0 10px; font-size: 1.8rem; line-height: 1.05;">About the Shop</h2>
                    <p style="margin: 0; color: var(--ink-soft); font-size: 0.96rem;">{{ $shop->description }}</p>
                </div>
            @endif

            <div class="card">
                <div style="display: flex; justify-content: space-between; align-items: baseline; flex-wrap: wrap; gap: 10px; padding-bottom: 14px; border-bottom: 1px solid var(--ink); margin-bottom: 6px;">
                    <h2 class="serif" style="margin: 0; font-size: 1.9rem; line-height: 1;">Service Menu</h2>
                    <span class="mono" style="font-size: 0.7rem; color: var(--ink-mute); text-transform: uppercase; letter-spacing: 0.1em;">
                        {{ $shop->services->count() }} {{ \Illuminate\Support\Str::plural('service', $shop->services->count()) }}
                    </span>
                </div>

                @forelse($shop->services as $svc)
                    <div style="padding: 16px 0; border-bottom: 1px solid var(--rule);">
                        <div class="menu-row" style="padding: 0; border-bottom: 0;">
                            <strong style="font-size: 1.02rem; font-weight: 600; color: var(--ink);">{{ $svc->name }}</strong>
                            <span class="menu-leader" aria-hidden="true"></span>
                            <span class="mono" style="font-size: 0.98rem; font-weight: 600; color: var(--ink); white-space: nowrap;">
                                {{ \App\Support\MoneyFormatter::format($svc->price_minor, $svc->currency_code) }}
                            </span>
                        </div>
                        @if($svc->description)
                            <div style="font-size: 0.87rem; color: var(--ink-soft); margin-top: 4px;">{{ $svc->description }}</div>
                        @endif
                        <div class="mono" style="font-size: 0.72rem; color: var(--ink-mute); margin-top: 6px; text-transform: uppercase; letter-spacing: 0.06em;">
                            {{ $svc->duration_minutes }} min &middot; No-show deposit
                            <span style="color: var(--accent); font-weight: 600;">{{ \App\Support\MoneyFormatter::format($svc->deposit_minor, $svc->currency_code) }}</span>
                        </div>
                    </div>
                @empty
                    <p class="muted" style="margin: 18px 0 4px;">No active services listed yet.</p>
                @endforelse
            </div>

            @if($shop->hours->isNotEmpty())
                @php
                    $dayNames = [0 => 'Sunday', 1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday'];
                @endphp
                <div class="card">
                    <div style="padding-bottom: 12px; border-bottom: 1px solid var(--ink); margin-bottom: 8px;">
                        <h2 class="serif" style="margin: 0; font-size: 1.9rem; line-height: 1;">Opening Hours</h2>
                    </div>
                    @foreach($shop->hours as $hour)
                        <div class="menu-row" style="padding: 10px 0; font-size: 0.92rem;">
                            <span style="color: var(--ink-soft);">{{ $dayNames[$hour->day_of_week] ?? '' }}</span>
                            <span class="menu-leader" aria-hidden="true"></span>
                            @if($hour->is_closed)
                                <span class="mono" style="font-size: 0.74rem; text-transform: uppercase; letter-spacing: 0.08em; color: var(--ink-mute);">Closed</span>
                            @else
                                <span class="mono" style="font-size: 0.84rem; color: var(--ink);">{{ substr((string) $hour->open_time, 0, 5) }} – {{ substr((string) $hour->close_time, 0, 5) }}</span>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <div style="position: sticky; top: 92px;">
            <livewire:booking-flow :shop="$shop" />
        </div>
    </div>
@endsection
