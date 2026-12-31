@extends('layouts.client')

@section('title', 'BarberBook — Precision Grooming, Booked Effortlessly')
@section('meta_description', 'Discover premier local barbershops by city and specialty (fade, waves, beard, shave). Reserve a chair online with transparent deposits and reminders.')

@section('content')
    <section class="hero" aria-labelledby="hero-heading">
        <div class="hero-eyebrow">
            <span class="dot-gold" aria-hidden="true"></span>
            Barber-Only Booking Platform
        </div>
        <h1 id="hero-heading">Precision Grooming.<br>Booked Effortlessly.</h1>
        <p>
            Find skilled barbers by city and specialty, lock your chair in seconds with a
            clear no-show deposit, and get automatic SMS &amp; email reminders before every cut.
        </p>
        <div style="display: flex; gap: 12px; flex-wrap: wrap;">
            <a class="btn btn-primary" href="#discover-shops">Find a Barber</a>
            <a class="btn btn-outline" href="/barber/login">List Your Barbershop</a>
        </div>
        <div class="hero-trust">
            <span><span class="dot-gold" aria-hidden="true"></span> Instant 10-minute slot holds</span>
            <span><span class="dot-gold" aria-hidden="true"></span> Full refund on cancellations</span>
            <span><span class="dot-gold" aria-hidden="true"></span> 24-hour &amp; 2-hour reminders</span>
        </div>
    </section>

    <section id="discover-shops" aria-label="Search barbershops">
        <div style="display: flex; justify-content: space-between; align-items: baseline; flex-wrap: wrap; gap: 12px; margin-bottom: 16px;">
            <div>
                <h2 style="margin: 0; font-size: 1.75rem;">Discover Barbershops</h2>
                <p class="muted" style="margin: 4px 0 0;">Filter by city or specialty to see live open chairs.</p>
            </div>
        </div>

        <livewire:shop-search />
    </section>
@endsection
