@extends('layouts.client')

@section('title', 'My Bookings — BarberBook')

@section('content')
    <div style="margin-bottom: 22px;">
        <h1 style="margin: 0 0 4px; font-size: 2.1rem;">My Bookings</h1>
        <p class="muted" style="margin: 0;">Track appointment confirmations, deposits, and cancellations.</p>
    </div>

    @if($errors->any())
        <div class="alert alert-error" role="alert">{{ $errors->first() }}</div>
    @endif

    @if($bookings->isEmpty())
        <div class="card" style="text-align: center; padding: 52px 24px;">
            <h2 class="serif" style="margin: 0 0 8px;">No appointments yet</h2>
            <p class="muted" style="margin: 0 0 20px;">Find a barbershop and reserve your chair in seconds.</p>
            <a class="btn btn-primary" href="{{ route('shops.index') }}">Explore barbershops</a>
        </div>
    @else
        <div style="display: grid; gap: 14px;">
            @foreach($bookings as $booking)
                @php
                    $canCancel = in_array($booking->status->value, ['pending_payment', 'booked', 'confirmed'], true);
                    $localTime = $booking->starts_at->setTimezone(new \DateTimeZone($booking->shop_timezone_snapshot))->format('D, M j, Y g:i A');
                @endphp
                <article class="card">
                    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px;">
                        <div>
                            <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap; margin-bottom: 6px;">
                                <h2 class="serif" style="margin: 0; font-size: 1.2rem;">{{ $booking->service_name_snapshot }}</h2>
                                <span class="status-pill is-{{ $booking->status->value }}">{{ str_replace('_', ' ', $booking->status->value) }}</span>
                            </div>
                            <p class="muted" style="margin: 0 0 4px; font-size: 0.92rem;">
                                {{ $booking->shop->name }} · {{ $localTime }} ({{ $booking->shop_timezone_snapshot }})
                            </p>
                            <p class="muted" style="margin: 0; font-size: 0.85rem;">
                                Ref: <strong style="color: var(--text);">{{ $booking->booking_ref }}</strong> ·
                                Deposit: <strong style="color: var(--accent);">{{ \App\Support\MoneyFormatter::format($booking->deposit_minor_snapshot, $booking->currency_code) }}</strong>
                                ({{ str_replace('_', ' ', $booking->deposit_status->value) }})
                            </p>
                        </div>
                        @if($canCancel)
                            <form method="POST" action="{{ route('web.bookings.cancel', $booking) }}">
                                @csrf
                                <button type="submit" class="btn btn-danger">Cancel booking</button>
                            </form>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
        <div style="margin-top: 24px;">{{ $bookings->links() }}</div>
    @endif
@endsection
