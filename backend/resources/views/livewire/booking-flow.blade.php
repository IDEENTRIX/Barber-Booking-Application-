<div class="card" style="border-color: var(--border-gold); box-shadow: var(--shadow);">
    <div style="margin-bottom: 18px; padding-bottom: 14px; border-bottom: 1px solid var(--border);">
        <h2 style="margin: 0 0 4px; font-size: 1.45rem;">Reserve a Chair</h2>
        <p class="muted" style="margin: 0; font-size: 0.85rem;">10-minute hold while you confirm · Full refund on cancellation</p>
    </div>

    @if($errorMessage)
        <div class="alert alert-error" role="alert" aria-live="polite">{{ $errorMessage }}</div>
    @endif

    @if($bookingRef)
        <div class="alert alert-success" role="status" aria-live="polite">
            <strong>Slot held: {{ $bookingRef }}</strong>
            @if($holdExpiresAt)
                — Complete your deposit before {{ $holdExpiresAt }} ({{ $shop->timezone }}).
            @endif
            <p style="margin: 8px 0 0; font-size: 0.88rem; opacity: 0.9;">
                Booking confirmation updates automatically once our server verifies your Stripe webhook.
            </p>
        </div>

        @if($clientSecret && $stripeKey !== '')
            <div class="card" style="margin: 14px 0; border-color: var(--border-gold); background: var(--bg-elevated);">
                <h3 style="margin-top: 0; font-size: 1rem;">Complete deposit payment</h3>
                <div
                    id="stripe-payment-element"
                    data-stripe-key="{{ $stripeKey }}"
                    data-client-secret="{{ $clientSecret }}"
                    data-return-url="{{ route('web.bookings') }}"
                    wire:ignore
                    x-data
                    x-init="
                        const mountStripe = () => {
                            if (typeof Stripe === 'undefined') { setTimeout(mountStripe, 150); return; }
                            if ($el.dataset.mounted === '1') return;
                            $el.dataset.mounted = '1';
                            const stripe = Stripe($el.dataset.stripeKey);
                            const elements = stripe.elements({ clientSecret: $el.dataset.clientSecret });
                            elements.create('payment').mount($el);
                            const btn = document.getElementById('stripe-pay-button');
                            const err = document.getElementById('stripe-payment-error');
                            if (btn) {
                                btn.addEventListener('click', async () => {
                                    btn.disabled = true;
                                    if (err) err.style.display = 'none';
                                    const res = await stripe.confirmPayment({
                                        elements,
                                        confirmParams: { return_url: $el.dataset.returnUrl },
                                    });
                                    if (res.error) {
                                        if (err) {
                                            err.textContent = res.error.message || 'Payment could not be completed.';
                                            err.style.display = 'block';
                                        }
                                        btn.disabled = false;
                                    }
                                });
                            }
                        };
                        mountStripe();
                    "
                ></div>
                <div id="stripe-payment-error" class="alert alert-error" role="alert" style="display: none; margin-top: 12px;"></div>
                <button id="stripe-pay-button" type="button" class="btn btn-primary" style="margin-top: 12px; width: 100%;">
                    Pay deposit securely
                </button>
            </div>
        @endif

        <a class="btn btn-primary" href="{{ route('web.bookings') }}" style="width: 100%;">Go to My Bookings</a>
    @else
        <div style="display: grid; gap: 18px;">
            <div>
                <div class="step-label"><span class="step-num">1</span> Service</div>
                <select id="booking-service" aria-label="Choose service" wire:model.live="serviceId">
                    @foreach($services as $svc)
                        <option value="{{ $svc->id }}">
                            {{ $svc->name }} — {{ $svc->duration_minutes }} min —
                            {{ \App\Support\MoneyFormatter::format($svc->price_minor, $svc->currency_code) }}
                            (Deposit {{ \App\Support\MoneyFormatter::format($svc->deposit_minor, $svc->currency_code) }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <div class="step-label"><span class="step-num">2</span> Day ({{ $shop->timezone }})</div>
                <input id="booking-date" aria-label="Choose day" type="date" wire:model.live="date" min="{{ now($shop->timezone)->format('Y-m-d') }}">
            </div>

            <div>
                <div class="step-label"><span class="step-num">3</span> Open Slot</div>
                <div wire:loading.delay wire:target="serviceId,date" class="muted" role="status" style="font-size: 0.85rem; margin-bottom: 8px;">
                    Checking live chair availability…
                </div>

                @if(count($availableSlots) === 0)
                    <p class="muted" style="font-size: 0.9rem; margin: 4px 0 0;">No open slots on this day. Try picking another date.</p>
                @else
                    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(135px, 1fr)); gap: 8px;">
                        @foreach($availableSlots as $slot)
                            @php
                                $slotKey = $slot['chair_id'] . '|' . $slot['starts_at'];
                                $isSelected = $selectedSlotKey === $slotKey;
                                $timeLabel = substr($slot['local_starts_at'], 11, 5);
                            @endphp
                            <button
                                type="button"
                                wire:click="selectSlot('{{ $slotKey }}')"
                                class="btn {{ $isSelected ? 'btn-primary' : 'btn-outline' }}"
                                style="min-height: 44px; padding: 6px 10px; font-size: 0.82rem; flex-direction: column; gap: 0; line-height: 1.25;"
                                aria-pressed="{{ $isSelected ? 'true' : 'false' }}"
                            >
                                <strong>{{ $timeLabel }}</strong>
                                <span style="font-size: 0.72rem; opacity: 0.85;">{{ $slot['chair_name'] }}</span>
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            <div>
                <div class="step-label"><span class="step-num">4</span> Notes (optional)</div>
                <textarea id="booking-notes" aria-label="Notes for your barber" rows="2" wire:model="notes" maxlength="500" placeholder="Fade height, beard preference, or notes for your barber"></textarea>
            </div>

            @auth
                <button
                    type="button"
                    class="btn btn-primary"
                    wire:click="submitHold"
                    wire:loading.attr="disabled"
                    style="width: 100%; min-height: 50px; font-size: 0.98rem;"
                    @disabled($selectedSlotKey === '')
                >
                    Hold Slot for 10 Minutes
                </button>
            @else
                <a class="btn btn-primary" href="{{ route('web.login') }}" style="width: 100%; min-height: 50px;">
                    Sign in to Reserve This Slot
                </a>
            @endauth
        </div>
    @endif
</div>
