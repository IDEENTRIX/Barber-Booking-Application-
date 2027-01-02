<div class="pass-card">
    <div class="pass-head">
        <div>
            <div class="mono" style="font-size: 0.66rem; text-transform: uppercase; letter-spacing: 0.14em; color: var(--accent); margin-bottom: 4px;">
                Appointment Pass
            </div>
            <h2 class="serif" style="margin: 0; font-size: 2rem; line-height: 1;">Reserve a Chair</h2>
            <p class="muted" style="margin: 6px 0 0; font-size: 0.84rem;">
                10-min hold during payment &middot;
                @if($shop->free_cancellation_cutoff_minutes === null)
                    Free cancellation &amp; reschedule anytime
                @elseif($shop->free_cancellation_cutoff_minutes === 0)
                    Deposits non-refundable on client cancel
                @else
                    Free cancel up to {{ round($shop->free_cancellation_cutoff_minutes / 60, 1) }}h before
                @endif
            </p>
        </div>
        <span class="tag-mono" style="white-space: nowrap;">Live</span>
    </div>

    @if($errorMessage)
        <div class="alert alert-error" role="alert" aria-live="polite">{{ $errorMessage }}</div>
    @endif

    @if($bookingRef)
        <div class="alert alert-success" role="status" aria-live="polite">
            <div class="mono" style="font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.1em; margin-bottom: 4px;">Slot held:</div>
            <strong class="mono" style="font-size: 1.05rem;">{{ $bookingRef }}</strong>
            @if($holdExpiresAt)
                <div style="margin-top: 4px; font-size: 0.86rem;">
                    Complete your deposit before <span class="mono">{{ $holdExpiresAt }}</span> ({{ $shop->timezone }}).
                </div>
            @endif
            <p style="margin: 8px 0 0; font-size: 0.84rem; opacity: 0.9;">
                Booking confirmation updates automatically once our server verifies your Stripe webhook.
            </p>
        </div>

        @if($clientSecret && $stripeKey !== '')
            <div style="margin: 16px 0; padding: 18px; border: 1px solid var(--ink); background: var(--paper);">
                <h3 class="mono" style="margin: 0 0 12px; font-size: 0.74rem; text-transform: uppercase; letter-spacing: 0.12em;">Complete deposit payment</h3>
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
                    Pay deposit securely &rarr;
                </button>
            </div>
        @endif

        <a class="btn btn-primary" href="{{ route('web.bookings') }}" style="width: 100%;">Go to My Bookings &rarr;</a>
    @else
        <div style="display: grid; gap: 20px;">
            <div>
                <label for="booking-service" class="step-label">01 &mdash; Service</label>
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
                <label for="booking-date" class="step-label">02 &mdash; Day ({{ $shop->timezone }})</label>
                <input id="booking-date" aria-label="Choose day" type="date" wire:model.live="date" min="{{ now($shop->timezone)->format('Y-m-d') }}">
            </div>

            <div>
                <span class="step-label">03 &mdash; Open Slot</span>
                <div wire:loading.delay wire:target="serviceId,date" class="mono muted" role="status" style="font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.08em; margin-bottom: 8px;">
                    Checking live chair availability&hellip;
                </div>

                @if(count($availableSlots) === 0)
                    <div style="padding: 16px; border: 1px dashed var(--rule-strong); background: var(--paper);">
                        <p class="muted" style="font-size: 0.88rem; margin: 0;">No open slots on this day. Try picking another date.</p>
                    </div>
                @else
                    @php
                        $slotKeys = array_map(fn ($s) => $s['chair_id'].'|'.$s['starts_at'], $availableSlots);
                        $currentIdx = array_search($selectedSlotKey, $slotKeys, true);
                        $sliderIdx = $currentIdx === false ? 0 : (int) $currentIdx;
                        $maxIdx = max(0, count($slotKeys) - 1);
                    @endphp
                    @if($maxIdx > 0)
                        <div
                            wire:key="fade-strip-{{ $serviceId }}-{{ $date }}-{{ count($slotKeys) }}"
                            x-data="{ keys: @js($slotKeys), idx: {{ $sliderIdx }} }"
                            style="margin-bottom: 12px;"
                        >
                            <div style="display: flex; justify-content: space-between; font-size: 0.72rem; color: var(--ink-mute); margin-bottom: 4px;">
                                <span>Booked (dark)</span>
                                <span>Drag to snap open slot</span>
                                <span>Open (mint)</span>
                            </div>
                            <div class="fade-strip">
                                <input
                                    type="range"
                                    class="fade-range"
                                    min="0"
                                    max="{{ $maxIdx }}"
                                    step="1"
                                    x-model.number="idx"
                                    x-on:change="$wire.selectSlot(keys[idx])"
                                    aria-label="Drag to snap to an open appointment time"
                                >
                            </div>
                        </div>
                    @endif
                    <div style="font-size: 0.72rem; font-weight: 600; color: var(--ink-mute); margin-bottom: 6px;">Or tap a time</div>
                    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(128px, 1fr)); gap: 8px;">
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
                                style="min-height: 48px; padding: 6px 10px; font-size: 0.8rem; flex-direction: column; gap: 2px; line-height: 1.2;"
                                aria-pressed="{{ $isSelected ? 'true' : 'false' }}"
                            >
                                <strong class="fade-display" style="font-size: 1.15rem;">{{ $timeLabel }}</strong>
                                <span style="font-size: 0.68rem; opacity: 0.85; font-weight: 400;">{{ $slot['chair_name'] }}</span>
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            <div>
                <label for="booking-notes" class="step-label">04 &mdash; Notes (optional)</label>
                <textarea id="booking-notes" aria-label="Notes for your barber" rows="2" wire:model="notes" maxlength="500" placeholder="Fade height, beard preference, or notes for your barber"></textarea>
            </div>

            <div style="padding: 12px 14px; border: 1px solid var(--rule-strong); background: var(--paper);">
                <div class="mono" style="font-size: 0.66rem; text-transform: uppercase; letter-spacing: 0.1em; color: var(--ink-mute); margin-bottom: 4px;">
                    Cancellation &amp; Reschedule Policy
                </div>
                <p style="margin: 0; font-size: 0.82rem; color: var(--ink-soft);">
                    @if($shop->free_cancellation_cutoff_minutes === null)
                        Cancel or reschedule anytime before your appointment for a full deposit refund.
                    @elseif($shop->free_cancellation_cutoff_minutes === 0)
                        This shop keeps client deposits on cancellation and does not allow client reschedules after booking. Barber cancellations always refund in full.
                    @else
                        Free cancellation or reschedule up to <strong class="mono">{{ round($shop->free_cancellation_cutoff_minutes / 60, 1) }} hours</strong> before start. Later client cancellations keep the deposit. Barber cancellations always refund in full.
                    @endif
                    No-shows may be marked after a {{ $shop->no_show_grace_minutes }}-minute grace period.
                    @if($shop->min_notice_minutes > 0)
                        Online bookings require at least {{ $shop->min_notice_minutes }} minutes notice.
                    @endif
                </p>
            </div>

            @auth('web')
                <button
                    type="button"
                    class="btn btn-primary"
                    wire:click="submitHold"
                    wire:loading.attr="disabled"
                    style="width: 100%; min-height: 52px; font-size: 0.94rem;"
                    @disabled($selectedSlotKey === '')
                >
                    Hold Slot for 10 Minutes &rarr;
                </button>
            @else
                <a class="btn btn-primary" href="{{ route('web.login') }}" style="width: 100%; min-height: 52px;">
                    Sign in to Reserve This Slot &rarr;
                </a>
            @endauth
        </div>
    @endif
</div>
