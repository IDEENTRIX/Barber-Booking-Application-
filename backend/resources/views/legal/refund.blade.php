@extends('layouts.client')

@section('title', 'Deposit & Refund Policy — BarberBook')

@section('content')
<article style="max-width: 780px; margin: 0 auto;">
    <div style="font-size: 0.78rem; font-weight: 600; color: var(--fade-ink-muted); letter-spacing: 0.06em; text-transform: uppercase; margin-bottom: 6px;">
        Legal &middot; Last updated {{ date('F j, Y') }}
    </div>
    <h1 class="fade-display" style="margin: 0 0 20px; font-size: clamp(2.4rem, 4.4vw, 3.2rem); font-weight: 800; line-height: 0.96;">
        DEPOSIT &amp; REFUND POLICY
    </h1>
    <div style="display: grid; gap: 18px; color: var(--fade-ink); font-size: 0.95rem; line-height: 1.65;">
        <p><strong>1. Transparent Deposits.</strong> Deposits are charged directly on the platform account at booking (never temporary card authorization holds that expire) and displayed clearly alongside the cancellation cut-off before you pay.</p>
        <p><strong>2. Client Cancellation &amp; Rescheduling.</strong> Each shop configures its own free cancellation cut-off (hours before the appointment). By default (no cut-off set), every client cancellation receives a full refund. If a cut-off is set, cancelling or rescheduling <em>before</em> the cut-off refunds or carries over the deposit in full; cancelling <em>after</em> the cut-off keeps the deposit for the shop.</p>
        <p><strong>3. Barber or Shop Cancellations.</strong> Any appointment cancelled by the barber, shop owner, or platform admin (including safe shop removal) always refunds 100% of a paid deposit.</p>
        <p><strong>4. Completed Appointments &amp; No-Shows.</strong> For completed appointments, the deposit is applied toward your service and transferred to the shop. No-shows can only be marked after the shop's grace period (default 10 minutes), trigger a client notification, and hold the deposit transfer for 24 hours so errors can be undone.</p>
        <p><strong>5. Expired Holds &amp; Late Payments.</strong> If a deposit succeeds after the 10-minute slot hold expires and the chair was already booked by another client, BarberBook automatically initiates a full refund.</p>
        <p><strong>6. Disputes &amp; Chargebacks.</strong> Refund and transfer statuses update strictly from verified Stripe webhooks. Chargebacks are tracked separately from refunds in our immutable deposit ledger.</p>
    </div>
</article>
@endsection
