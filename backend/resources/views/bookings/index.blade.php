@extends('layouts.client')

@section('title', 'My Bookings — BarberBook')

@section('content')
    <div class="section-head" style="margin-bottom: 28px;">
        <div>
            <div class="eyebrow" style="margin-bottom: 10px;">Client Ledger</div>
            <h1 class="serif" style="margin: 0; font-size: clamp(2.4rem, 4.4vw, 3.4rem); line-height: 0.98;">My Bookings</h1>
        </div>
        <a class="btn btn-outline" href="{{ route('shops.index') }}" style="min-height: 42px;">Book another chair &rarr;</a>
    </div>

    @if($errors->any())
        <div class="alert alert-error" role="alert">{{ $errors->first() }}</div>
    @endif

    @if($bookings->isEmpty())
        <div class="card" style="text-align: center; padding: 60px 24px;">
            <h2 class="serif" style="margin: 0 0 8px; font-size: 2rem;">No appointments yet</h2>
            <p class="muted" style="margin: 0 0 24px;">Find an atelier barbershop and reserve your chair in seconds.</p>
            <a class="btn btn-primary" href="{{ route('shops.index') }}">Explore directory &rarr;</a>
        </div>
    @else
        <div style="display: grid; gap: 16px;">
            @foreach($bookings as $booking)
                @php
                    $canCancel = in_array($booking->status->value, ['pending_payment', 'booked', 'confirmed'], true);
                    $canReschedule = $booking->canClientReschedule();
                    $tz = new \DateTimeZone($booking->shop_timezone_snapshot);
                    $localTime = $booking->starts_at->setTimezone($tz)->format('D, M j, Y g:i A');
                    $cutoffUtc = $booking->cancellationCutoffAtUtc();
                    $cutoffLocal = $cutoffUtc?->setTimezone($tz)->format('D, M j, Y g:i A');
                    $withinFree = $booking->isWithinFreeCancellationWindow();
                    $defaultNewTime = $booking->starts_at->setTimezone($tz)->format('Y-m-d\TH:i');
                    $activeChairs = $booking->shop->chairs->where('is_active', true);
                @endphp
                <article class="card" style="border-color: var(--ink);">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 18px;">
                        <div style="flex: 1; min-width: 260px;">
                            <div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 8px;">
                                <h2 class="serif" style="margin: 0; font-size: 1.65rem; line-height: 1;">{{ $booking->service_name_snapshot }}</h2>
                                <span class="status-pill is-{{ $booking->status->value }}">{{ str_replace('_', ' ', $booking->status->value) }}</span>
                                @if($booking->reschedule_count > 0)
                                    <span class="tag-mono">Moved {{ $booking->reschedule_count }}x</span>
                                @endif
                            </div>
                            <p style="margin: 0 0 6px; font-size: 0.94rem; color: var(--ink-soft);">
                                <strong style="color: var(--ink);">{{ $booking->shop->name }}</strong>
                                &middot; {{ $booking->chair->display_name }}
                                &middot; {{ $localTime }} ({{ $booking->shop_timezone_snapshot }})
                            </p>
                            <p class="mono muted" style="margin: 0; font-size: 0.74rem; letter-spacing: 0.04em;">
                                REF <strong style="color: var(--ink);">{{ $booking->booking_ref }}</strong> &middot;
                                DEPOSIT <strong style="color: var(--accent);">{{ \App\Support\MoneyFormatter::format($booking->deposit_minor_snapshot, $booking->currency_code) }}</strong>
                                ({{ str_replace('_', ' ', $booking->deposit_status->value) }})
                            </p>
                            @if($booking->status->value === 'no_show' && $booking->no_show_transfer_due_at !== null)
                                <p class="mono" style="margin: 6px 0 0; font-size: 0.72rem; color: var(--accent-deep);">
                                    No-show review hold: deposit transfer scheduled for {{ $booking->no_show_transfer_due_at->setTimezone($tz)->format('D, M j, Y g:i A') }} ({{ $booking->shop_timezone_snapshot }}).
                                </p>
                            @endif
                            @if($canCancel)
                                <p class="mono" style="margin: 8px 0 0; font-size: 0.7rem; color: {{ $withinFree ? 'var(--forest)' : 'var(--accent-deep)' }};">
                                    @if($booking->cancellation_cutoff_minutes_snapshot === null)
                                        Accepted policy: Free cancellation &amp; reschedule anytime before start.
                                    @elseif($booking->cancellation_cutoff_minutes_snapshot === 0)
                                        Accepted policy: Deposit is non-refundable on client cancellation; client rescheduling is disabled.
                                    @elseif($withinFree)
                                        Accepted policy: Free cancellation &amp; reschedule until {{ $cutoffLocal }} ({{ $booking->shop_timezone_snapshot }}).
                                    @else
                                        Cut-off passed ({{ $cutoffLocal }}): rescheduling is closed and cancelling keeps the deposit.
                                    @endif
                                </p>
                            @endif
                        </div>

                        <div style="display: flex; flex-direction: column; gap: 10px; align-items: flex-end;">
                            @if($booking->status->value === 'pending_payment' && $booking->deposit_minor_snapshot > 0)
                                <a class="btn btn-primary" href="{{ route('web.bookings.pay', $booking) }}" style="min-height: 40px; padding: 0 16px;">
                                    Complete Payment &rarr;
                                </a>
                            @endif
                            @if($canCancel)
                                <form method="POST" action="{{ route('web.bookings.cancel', $booking) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-danger" style="min-height: 40px; padding: 0 16px;">
                                        {{ $withinFree || $booking->deposit_status->value !== 'paid' ? 'Cancel booking' : 'Cancel (deposit kept)' }}
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>

                    @if($canReschedule && $activeChairs->isNotEmpty())
                        <details style="margin-top: 16px; padding-top: 14px; border-top: 1px dashed var(--rule-strong);">
                            <summary class="mono" style="cursor: pointer; font-size: 0.74rem; text-transform: uppercase; letter-spacing: 0.1em; color: var(--ink); font-weight: 600;">
                                Reschedule appointment (deposit carries over)
                            </summary>
                            <form method="POST" action="{{ route('web.bookings.reschedule', $booking) }}" style="margin-top: 14px; display: grid; gap: 12px; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); align-items: end;">
                                @csrf
                                <div>
                                    <label for="chair-{{ $booking->id }}">Chair</label>
                                    <select id="chair-{{ $booking->id }}" name="chair_id" required>
                                        @foreach($activeChairs as $chair)
                                            <option value="{{ $chair->id }}" @selected($chair->id === $booking->chair_id)>{{ $chair->display_name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label for="start-{{ $booking->id }}">New Time ({{ $booking->shop_timezone_snapshot }})</label>
                                    <input id="start-{{ $booking->id }}" type="datetime-local" name="local_starts_at" value="{{ $defaultNewTime }}" required>
                                </div>
                                <div>
                                    <label for="reason-{{ $booking->id }}">Reason (optional)</label>
                                    <input id="reason-{{ $booking->id }}" type="text" name="reason" maxlength="255" placeholder="Running late, etc.">
                                </div>
                                <div>
                                    <button type="submit" class="btn btn-primary" style="width: 100%; min-height: 46px;">Move Slot &rarr;</button>
                                </div>
                            </form>
                        </details>
                    @endif
                </article>
            @endforeach
        </div>
        <div style="margin-top: 28px;">{{ $bookings->links() }}</div>
    @endif
@endsection
