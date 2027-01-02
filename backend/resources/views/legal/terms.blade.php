@extends('layouts.client')

@section('title', 'Terms of Service — BarberBook')

@section('content')
<article style="max-width: 780px; margin: 0 auto;">
    <div style="font-size: 0.78rem; font-weight: 600; color: var(--fade-ink-muted); letter-spacing: 0.06em; text-transform: uppercase; margin-bottom: 6px;">
        Legal &middot; Last updated {{ date('F j, Y') }}
    </div>
    <h1 class="fade-display" style="margin: 0 0 20px; font-size: clamp(2.4rem, 4.4vw, 3.2rem); font-weight: 800; line-height: 0.96;">
        TERMS OF SERVICE
    </h1>
    <div style="display: grid; gap: 18px; color: var(--fade-ink); font-size: 0.95rem; line-height: 1.65;">
        <p><strong>1. Platform Role.</strong> BarberBook connects clients with independent barbershops for in-person grooming appointments. Each shop sets its own services, pricing, durations, hours, deposits, and cancellation cut-off window.</p>
        <p><strong>2. Accounts &amp; Security.</strong> You are responsible for maintaining the confidentiality of your account credentials. Client, Barber Studio, and Admin portals enforce strict role-based access control.</p>
        <p><strong>3. Deposits &amp; Booking Holds.</strong> Online slots requiring a deposit are held for 10 minutes during payment. Appointments are confirmed only after Stripe verifies payment via signed webhook. If payment arrives after a hold expires and the slot is no longer available, a full refund is issued automatically.</p>
        <p><strong>4. Rescheduling, Cancellations &amp; No-Shows.</strong> Each booking snapshots the shop's cancellation cut-off policy accepted at booking time. See our <a href="{{ route('legal.refund') }}">Deposit &amp; Refund Policy</a> for full details. Barbers may mark a no-show only after the shop's grace period (default 10 minutes), and deposit transfers are held 24 hours for review/reversal.</p>
        <p><strong>5. Barber Subscriptions.</strong> Monthly shop subscriptions (per chair or whole shop) are sold exclusively on the Barber Studio web dashboard. Unpaid shops may be paused from accepting new online bookings.</p>
        <p><strong>6. Acceptable Use.</strong> Abuse, fraudulent chargebacks, scraping, unauthorized cross-shop access attempts, or spam will result in account suspension.</p>
    </div>
</article>
@endsection
