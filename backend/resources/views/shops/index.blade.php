@extends('layouts.client')

@section('title', 'BarberBook — An Atelier Directory for Modern Barbers')
@section('meta_description', 'Discover craft-first local barbershops by city and specialty (fade, waves, beard, shave). Instant 10-minute chair holds and transparent refundable deposits.')

@section('content')
    <section class="atelier-hero" aria-labelledby="hero-heading">
        <div>
            <div class="eyebrow">Issue 01 · Barber-Only Booking</div>
            <h1 id="hero-heading">Cut with <em>intention.</em><br>Booked in seconds.</h1>
            <p class="hero-lead">
                A dedicated directory for craft-first barbershops. Filter by city and specialty,
                lock an open chair with a transparent deposit, and receive automatic reminders
                before every appointment.
            </p>
            <div style="display: flex; gap: 12px; flex-wrap: wrap;">
                <a class="btn btn-primary" href="#directory">Explore Directory &rarr;</a>
                <a class="btn btn-outline" href="/barber/login">List Your Shop</a>
            </div>

            <div class="hero-metrics">
                <div>
                    <div class="metric-val mono">10m</div>
                    <div class="metric-lbl">Slot Hold Lock</div>
                </div>
                <div>
                    <div class="metric-val mono">Policy</div>
                    <div class="metric-lbl">Clear Cut-Off Terms</div>
                </div>
                <div>
                    <div class="metric-val mono">24+2h</div>
                    <div class="metric-lbl">SMS &amp; Email Alerts</div>
                </div>
            </div>
        </div>

        <div class="hero-media-wrap">
            <div class="hero-frame" role="img" aria-label="Sunlit minimalist luxury barbershop interior"></div>
            <a class="hero-ticket" href="{{ route('shops.show', 'crown-cuts-austin') }}">
                <div class="ticket-kicker">Featured Chair · Open Now</div>
                <div class="ticket-name">Crown Cuts Studio</div>
                <div class="ticket-meta">AUSTIN, TX · FADES / BEARD / SHAVE &rarr;</div>
            </a>
        </div>
    </section>

    <div class="ticker" aria-hidden="true">
        <div class="ticker-track">
            <span>Precision Fades</span><b>&bull;</b>
            <span>360 Waves</span><b>&bull;</b>
            <span>Beard Sculpting</span><b>&bull;</b>
            <span>Hot Towel Shaves</span><b>&bull;</b>
            <span>Zero Double-Booking</span><b>&bull;</b>
            <span>Refundable Deposits</span><b>&bull;</b>
            <span>Precision Fades</span><b>&bull;</b>
            <span>360 Waves</span><b>&bull;</b>
            <span>Beard Sculpting</span><b>&bull;</b>
            <span>Hot Towel Shaves</span><b>&bull;</b>
            <span>Zero Double-Booking</span><b>&bull;</b>
            <span>Refundable Deposits</span><b>&bull;</b>
        </div>
    </div>

    <section class="process-strip" aria-label="How BarberBook works">
        <div class="process-cell">
            <div class="process-num">01 / DISCOVER</div>
            <h2 class="process-title">Find your craft.</h2>
            <p class="process-desc">Search published shops by city and exact specialty — fade, waves, beard, or classic straight-razor shave.</p>
        </div>
        <div class="process-cell">
            <div class="process-num">02 / RESERVE</div>
            <h2 class="process-title">Lock the chair.</h2>
            <p class="process-desc">Real UTC time-zone-safe slots with a 10-minute payment hold and database-enforced double-booking protection.</p>
        </div>
        <div class="process-cell">
            <div class="process-num">03 / ARRIVE</div>
            <h2 class="process-title">Never miss a cut.</h2>
            <p class="process-desc">Automatic day-before and 2-hour reminders by SMS and email. Reschedule or cancel per each shop's clear cut-off policy; barber cancels always refund.</p>
        </div>
    </section>

    <section id="directory" aria-label="Barbershop Directory">
        <div class="section-head">
            <div>
                <div class="eyebrow" style="margin-bottom: 8px;">Live Directory</div>
                <h2>Open Chairs &amp; Ateliers</h2>
            </div>
            <div class="mono muted" style="font-size: 0.76rem; letter-spacing: 0.08em; text-transform: uppercase;">
                Real-Time Availability
            </div>
        </div>

        <livewire:shop-search />
    </section>
@endsection
