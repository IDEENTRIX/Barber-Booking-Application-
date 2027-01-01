@extends('layouts.client')

@section('title', 'Payments & Deposits — BarberBook')

@section('content')
<section style="max-width: 920px; margin: 0 auto;">
    <div style="display: flex; align-items: flex-end; justify-content: space-between; flex-wrap: wrap; gap: 16px; padding-bottom: 18px; border-bottom: 1px solid var(--fade-border); margin-bottom: 20px;">
        <div>
            <div style="font-size: 0.78rem; font-weight: 600; color: var(--fade-ink-muted); letter-spacing: 0.06em; text-transform: uppercase; margin-bottom: 6px;">
                Client Portal &middot; Stripe Test Mode
            </div>
            <h1 class="fade-display" style="margin: 0; font-size: clamp(2.4rem, 4.4vw, 3.4rem); font-weight: 800; line-height: 0.95; color: var(--fade-ink);">
                PAYMENTS &amp; DEPOSITS
            </h1>
        </div>
        <a class="fade-btn fade-btn-secondary" href="{{ route('web.bookings') }}" style="text-decoration: none;">My Bookings</a>
    </div>

    <!-- Summary Totals (integer minor units formatted cleanly) -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 12px; margin-bottom: 24px;">
        <div style="background: var(--fade-surface); border: 1px solid var(--fade-border); border-radius: 3px; padding: 16px;">
            <div style="font-size: 0.75rem; font-weight: 600; color: var(--fade-ink-muted); text-transform: uppercase; letter-spacing: 0.06em;">Total Paid</div>
            <div class="fade-display" style="font-size: 2.2rem; font-weight: 700; color: var(--fade-ink); line-height: 1.05; margin-top: 4px;">
                {{ \App\Support\MoneyFormatter::format($summary['total_paid_minor'], $currency) }}
            </div>
        </div>
        <div style="background: var(--fade-open-slot); border: 1px solid var(--fade-border-strong); border-radius: 3px; padding: 16px;">
            <div style="font-size: 0.75rem; font-weight: 600; color: var(--fade-on-open-slot); text-transform: uppercase; letter-spacing: 0.06em;">Held for Upcoming</div>
            <div class="fade-display" style="font-size: 2.2rem; font-weight: 700; color: var(--fade-on-open-slot); line-height: 1.05; margin-top: 4px;">
                {{ \App\Support\MoneyFormatter::format($summary['held_minor'], $currency) }}
            </div>
        </div>
        <div style="background: var(--fade-surface); border: 1px solid var(--fade-border); border-radius: 3px; padding: 16px;">
            <div style="font-size: 0.75rem; font-weight: 600; color: var(--fade-ink-muted); text-transform: uppercase; letter-spacing: 0.06em;">Refunded</div>
            <div class="fade-display" style="font-size: 2.2rem; font-weight: 700; color: var(--fade-ink); line-height: 1.05; margin-top: 4px;">
                {{ \App\Support\MoneyFormatter::format($summary['total_refunded_minor'], $currency) }}
            </div>
        </div>
        <div style="background: var(--fade-surface); border: 1px solid var(--fade-border); border-radius: 3px; padding: 16px;">
            <div style="font-size: 0.75rem; font-weight: 600; color: var(--fade-ink-muted); text-transform: uppercase; letter-spacing: 0.06em;">Kept (No-Show / Late)</div>
            <div class="fade-display" style="font-size: 2.2rem; font-weight: 700; color: var(--fade-danger); line-height: 1.05; margin-top: 4px;">
                {{ \App\Support\MoneyFormatter::format($summary['kept_minor'], $currency) }}
            </div>
        </div>
    </div>

    <div style="padding: 12px 14px; background: var(--fade-surface-subtle); border: 1px solid var(--fade-border); border-radius: 3px; margin-bottom: 20px; font-size: 0.84rem; color: var(--fade-ink-muted);">
        All deposits are processed securely by <strong style="color: var(--fade-ink);">Stripe</strong> (TEST mode). Card details are never stored on BarberBook servers. Refund and transfer statuses update strictly from verified Stripe webhooks.
    </div>

    @if($payments->isEmpty())
        <div style="border: 1px dashed var(--fade-border-strong); border-radius: 3px; background: var(--fade-surface); text-align: center; padding: 52px 24px;">
            <h2 class="fade-display" style="margin: 0 0 8px; font-size: 2rem; font-weight: 700;">No payments yet</h2>
            <p style="margin: 0 0 20px; color: var(--fade-ink-muted);">When you book an appointment requiring a deposit, receipts and refund statuses appear here.</p>
            <a class="fade-btn fade-btn-primary" href="{{ route('shops.index') }}" style="text-decoration: none;">Find a barber</a>
        </div>
    @else
        <div style="border-top: 1px solid var(--fade-border); border-bottom: 1px solid var(--fade-border);">
            @foreach($payments as $payment)
                @php
                    $booking = $payment->booking;
                    $depositVal = $booking->deposit_status->value;
                    $isOpen = in_array($depositVal, ['paid', 'applied'], true);
                    $isDanger = in_array($depositVal, ['kept', 'refund_failed', 'disputed'], true) || $payment->status->value === 'failed';
                    $statusClass = $isDanger ? 'fade-status fade-status--danger' : ($isOpen ? 'fade-status fade-status--open' : 'fade-status');
                    $latestRefund = $payment->refunds->sortByDesc('id')->first();
                @endphp
                <article style="padding: 16px 0; border-bottom: 1px solid var(--fade-border); display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; flex-wrap: wrap;">
                    <div style="min-width: 220px;">
                        <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin-bottom: 4px;">
                            <strong style="font-size: 1rem; color: var(--fade-ink);">{{ $booking->service_name_snapshot }}</strong>
                            <span class="{{ $statusClass }}">
                                {{ ucwords(str_replace('_', ' ', $depositVal)) }}
                            </span>
                        </div>
                        <div style="font-size: 0.85rem; color: var(--fade-ink-muted);">
                            {{ $booking->shop->name }} &middot; Ref <strong style="color: var(--fade-ink);">{{ $booking->booking_ref }}</strong>
                        </div>
                        <div style="font-size: 0.78rem; color: var(--fade-ink-muted); margin-top: 4px;">
                            Payment status: {{ ucwords(str_replace('_', ' ', $payment->status->value)) }}
                            @if($payment->paid_at)
                                &middot; Paid {{ $payment->paid_at->format('M j, Y') }}
                            @endif
                            @if($latestRefund)
                                &middot; Refund: {{ ucwords(str_replace('_', ' ', $latestRefund->status->value)) }}
                            @endif
                        </div>
                        @if($payment->failure_message)
                            <div style="font-size: 0.78rem; color: var(--fade-danger); margin-top: 4px;">
                                {{ $payment->failure_message }}
                            </div>
                        @endif
                    </div>

                    <div style="text-align: right; flex-shrink: 0;">
                        <div class="fade-display" style="font-size: 1.9rem; font-weight: 700; line-height: 1; color: var(--fade-ink);">
                            {{ \App\Support\MoneyFormatter::format($payment->amount_minor, $payment->currency_code) }}
                        </div>
                        @if($booking->status->value === 'pending_payment')
                            <a href="{{ route('web.bookings') }}" style="display: inline-block; margin-top: 6px; font-size: 0.78rem; font-weight: 600; color: var(--fade-primary);">
                                Complete checkout &rarr;
                            </a>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</section>
@endsection
