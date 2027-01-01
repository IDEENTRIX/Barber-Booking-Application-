@extends('layouts.client')

@section('title', 'BarberBook — Open Today | The Fade')
@section('meta_description', 'Find US barbershops open today by city and specialty. Drag to pick an open time, pay a transparent deposit, and get automatic SMS & email reminders.')

@section('content')
    <section aria-labelledby="discover-heading" style="max-width: 920px; margin: 0 auto;">
        <div style="display: flex; align-items: flex-end; justify-content: space-between; flex-wrap: wrap; gap: 16px; padding-bottom: 18px; border-bottom: 1px solid var(--fade-border);">
            <div>
                <div style="font-size: 0.78rem; font-weight: 600; color: var(--fade-ink-muted); letter-spacing: 0.06em; text-transform: uppercase; margin-bottom: 6px;">
                    BarberBook &middot; Find a Barber
                </div>
                <h1 id="discover-heading" class="fade-display" style="margin: 0; font-size: clamp(2.8rem, 5.2vw, 4rem); font-weight: 800; line-height: 0.94; color: var(--fade-ink);">
                    OPEN TODAY
                </h1>
                <p style="margin: 8px 0 0; font-size: 0.96rem; color: var(--fade-ink-muted); max-width: 560px;">
                    Pick a barber, see real next open times, and book in under a minute. Deposit and cancellation cut-off are always shown before you pay.
                </p>
            </div>
            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                <a class="fade-btn fade-btn-secondary" href="/barber/login" style="text-decoration: none;">For Barbers</a>
            </div>
        </div>

        <div class="fade-strip" aria-hidden="true" style="height: 10px; min-height: 10px; margin: 16px 0 22px; border: 0; border-radius: 2px;"></div>

        <livewire:shop-search />
    </section>
@endsection
