@extends('layouts.client')

@section('title', "Complete Deposit — {$booking->booking_ref} | BarberBook")

@push('head')
@if($stripeKey !== '')
<script src="https://js.stripe.com/v3/" async></script>
@endif
@endpush

@section('content')
<div class="pass-card" style="max-width: 560px; margin: 24px auto;">
    <div class="mono" style="font-size: 0.68rem; text-transform: uppercase; letter-spacing: 0.14em; color: var(--accent); margin-bottom: 6px;">
        Resume Payment &middot; {{ $booking->booking_ref }}
    </div>
    <h1 class="serif" style="margin: 0 0 12px; font-size: 2.2rem; line-height: 1;">Complete Your Deposit</h1>
    <p class="muted" style="margin: 0 0 16px; font-size: 0.92rem;">
        <strong style="color: var(--ink);">{{ $booking->service_name_snapshot }}</strong> at {{ $booking->shop->name }}
        &middot; Deposit <strong style="color: var(--ink);">{{ \App\Support\MoneyFormatter::format($booking->deposit_minor_snapshot, $booking->currency_code) }}</strong>
    </p>
    @if($booking->hold_expires_at)
        <p class="mono" style="font-size: 0.78rem; color: var(--fade-ink-muted); margin: 0 0 18px;">
            Hold expires at {{ $booking->hold_expires_at->setTimezone(new \DateTimeZone($booking->shop_timezone_snapshot))->format('D, M j g:i A') }} ({{ $booking->shop_timezone_snapshot }}).
        </p>
    @endif

    @if($errorMessage)
        <div class="alert alert-error" role="alert">{{ $errorMessage }}</div>
    @endif

    @if($clientSecret && $stripeKey !== '')
        <div
            id="resume-stripe-element"
            data-stripe-key="{{ $stripeKey }}"
            data-client-secret="{{ $clientSecret }}"
            data-return-url="{{ route('web.bookings') }}"
            style="margin-bottom: 16px;"
        ></div>
        <div id="resume-stripe-error" class="alert alert-error" role="alert" style="display: none; margin-bottom: 12px;"></div>
        <button id="resume-stripe-pay-btn" type="button" class="btn btn-primary" style="width: 100%; min-height: 48px;">
            Pay {{ \App\Support\MoneyFormatter::format($booking->deposit_minor_snapshot, $booking->currency_code) }} Deposit &rarr;
        </button>
        <script>
            (function () {
                var el = document.getElementById('resume-stripe-element');
                var btn = document.getElementById('resume-stripe-pay-btn');
                var err = document.getElementById('resume-stripe-error');
                if (!el || !btn) return;
                function mount() {
                    if (typeof Stripe === 'undefined') { setTimeout(mount, 150); return; }
                    var stripe = Stripe(el.dataset.stripeKey);
                    var elements = stripe.elements({ clientSecret: el.dataset.clientSecret });
                    elements.create('payment').mount(el);
                    btn.addEventListener('click', async function () {
                        btn.disabled = true;
                        err.style.display = 'none';
                        var res = await stripe.confirmPayment({
                            elements: elements,
                            confirmParams: { return_url: el.dataset.returnUrl },
                        });
                        if (res.error) {
                            err.textContent = res.error.message || 'Payment could not be completed.';
                            err.style.display = 'block';
                            btn.disabled = false;
                        }
                    });
                }
                mount();
            })();
        </script>
    @endif

    <div style="margin-top: 16px;">
        <a class="fade-btn fade-btn-secondary" href="{{ route('web.bookings') }}" style="text-decoration: none;">&larr; Back to My Bookings</a>
    </div>
</div>
@endsection
