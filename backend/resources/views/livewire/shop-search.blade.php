<div>
    <!-- Compact Search & Specialty Strip (The Fade: Screen 1 Discover) -->
    <div style="display: grid; gap: 12px; margin-bottom: 20px;">
        <div style="display: grid; gap: 10px; grid-template-columns: minmax(0, 1fr) auto; align-items: end;">
            <div>
                <label for="search-city" style="font-family: var(--fade-font-body); font-size: 0.78rem; font-weight: 600; color: var(--fade-ink-muted); margin-bottom: 4px; text-transform: none; letter-spacing: 0;">City</label>
                <input
                    id="search-city"
                    type="text"
                    wire:model.live.debounce.300ms="city"
                    placeholder="Austin, Dallas, Chicago…"
                    style="min-height: 48px; border-radius: 3px; border-color: var(--fade-border);"
                >
            </div>
            <button
                type="button"
                class="fade-btn fade-btn-secondary"
                wire:click="resetFilters"
                style="min-height: 48px;"
            >
                Reset
            </button>
        </div>

        @if($specialties->isNotEmpty())
            <div role="group" aria-label="Filter by specialty" style="display: flex; gap: 8px; flex-wrap: wrap; align-items: center;">
                <button
                    type="button"
                    wire:click="$set('specialty', '')"
                    aria-pressed="{{ $specialty === '' ? 'true' : 'false' }}"
                    style="min-height: 44px; padding: 0 14px; font-family: var(--fade-font-body); font-size: 0.84rem; font-weight: 600; border-radius: 3px; cursor: pointer; border: 1px solid {{ $specialty === '' ? 'var(--fade-ink)' : 'var(--fade-border)' }}; background: {{ $specialty === '' ? 'var(--fade-ink)' : 'var(--fade-surface)' }}; color: {{ $specialty === '' ? 'var(--fade-bg)' : 'var(--fade-ink)' }};"
                >
                    All Cuts
                </button>
                @foreach($specialties as $item)
                    @php $active = $specialty === $item->slug; @endphp
                    <button
                        type="button"
                        wire:click="$set('specialty', '{{ $item->slug }}')"
                        aria-pressed="{{ $active ? 'true' : 'false' }}"
                        style="min-height: 44px; padding: 0 14px; font-family: var(--fade-font-body); font-size: 0.84rem; font-weight: 600; border-radius: 3px; cursor: pointer; border: 1px solid {{ $active ? 'var(--fade-ink)' : 'var(--fade-border)' }}; background: {{ $active ? 'var(--fade-ink)' : 'var(--fade-surface)' }}; color: {{ $active ? 'var(--fade-bg)' : 'var(--fade-ink)' }};"
                    >
                        {{ $item->name }}
                    </button>
                @endforeach
                <span style="margin-left: auto; font-size: 0.8rem; font-weight: 500; color: var(--fade-ink-muted);">
                    {{ $shops->total() }} {{ \Illuminate\Support\Str::plural('shop', $shops->total()) }}
                </span>
            </div>
        @endif
    </div>

    <div wire:loading.delay role="status" aria-live="polite" style="margin-bottom: 12px; font-size: 0.82rem; font-weight: 600; color: var(--fade-ink-muted);">
        Updating open times&hellip;
    </div>

    @if($shops->isEmpty())
        <div style="border: 1px dashed var(--fade-border-strong); border-radius: 3px; background: var(--fade-surface); text-align: center; padding: 48px 24px;">
            <h2 class="fade-display" style="margin: 0 0 6px; font-size: 2rem; font-weight: 700; color: var(--fade-ink);">No shops match</h2>
            <p style="margin: 0 0 18px; font-size: 0.92rem; color: var(--fade-ink-muted);">
                Try clearing your city or picking another specialty to see open chairs.
            </p>
            <button type="button" class="fade-btn fade-btn-primary" wire:click="resetFilters">Show all shops</button>
        </div>
    @else
        <!-- Ruled rows (not identical rounded cards) -->
        <div style="border-top: 1px solid var(--fade-border); border-bottom: 1px solid var(--fade-border);">
            @foreach($shops as $shop)
                @php
                    $meta = $shopMeta[$shop->id] ?? [
                        'next_label' => null,
                        'button_label' => 'See times',
                        'booked_fraction' => 0.15,
                        'min_price_minor' => null,
                        'min_deposit_minor' => null,
                    ];
                    $fillPct = (int) round($meta['booked_fraction'] * 100);
                    $depositText = $meta['min_deposit_minor'] !== null
                        ? \App\Support\MoneyFormatter::format($meta['min_deposit_minor'], $shop->currency_code).' deposit'
                        : 'Deposit per service';
                @endphp
                <article style="padding: 18px 0; border-bottom: 1px solid var(--fade-border); display: flex; flex-direction: column; gap: 10px;">
                    <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 16px;">
                        <div style="min-width: 0;">
                            <h2 style="margin: 0 0 2px; font-size: 1.15rem; font-weight: 700; line-height: 1.25; color: var(--fade-ink);">
                                <a href="{{ route('shops.show', $shop->slug) }}" style="text-decoration: none; color: inherit;">
                                    {{ $shop->name }}
                                </a>
                            </h2>
                            <div style="font-size: 0.84rem; color: var(--fade-ink-muted);">
                                {{ $shop->city }}{{ $shop->region ? ', '.$shop->region : '' }}
                                &middot; {{ $shop->chairs_count ?? 1 }} {{ ($shop->chairs_count ?? 1) === 1 ? 'chair' : 'chairs' }}
                                &middot; {{ $depositText }}
                            </div>
                            @if($shop->specialties->isNotEmpty())
                                <div style="margin-top: 6px; display: flex; flex-wrap: wrap; gap: 6px;">
                                    @foreach($shop->specialties as $spec)
                                        <span class="fade-status">{{ $spec->name }}</span>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        <div style="text-align: right; flex-shrink: 0;">
                            @if($meta['min_price_minor'] !== null)
                                <div class="fade-display" style="font-size: 2.15rem; font-weight: 700; line-height: 0.95; color: var(--fade-ink);">
                                    {{ \App\Support\MoneyFormatter::format($meta['min_price_minor'], $shop->currency_code) }}
                                </div>
                                <div style="font-size: 0.72rem; color: var(--fade-ink-muted); margin-top: 2px;">from</div>
                            @endif
                        </div>
                    </div>

                    <!-- Quiet Fade Density Bar: booked dense dark -> open Towel Mint -->
                    <div
                        aria-hidden="true"
                        style="height: 8px; width: 100%; background: var(--fade-open-slot); border-radius: 2px; overflow: hidden;"
                    >
                        <div style="height: 100%; width: {{ $fillPct }}%; background: linear-gradient(90deg, var(--fade-booked-slot) 0%, var(--fade-booked-slot) 60%, var(--fade-ink-muted) 100%);"></div>
                    </div>

                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;">
                        <div style="font-size: 0.86rem; color: var(--fade-ink);">
                            @if($meta['next_label'] !== null)
                                Next open: <strong>{{ $meta['next_label'] }}</strong>
                            @else
                                <span style="color: var(--fade-ink-muted);">Check upcoming days</span>
                            @endif
                            <span style="margin-left: 8px; font-size: 0.76rem; color: var(--fade-ink-muted);">
                                @if($shop->free_cancellation_cutoff_minutes === null)
                                    &middot; Free cancel anytime
                                @elseif($shop->free_cancellation_cutoff_minutes === 0)
                                    &middot; Deposit non-refundable
                                @else
                                    &middot; {{ round($shop->free_cancellation_cutoff_minutes / 60, 1) }}h free cancel
                                @endif
                            </span>
                        </div>

                        <a
                            class="fade-btn fade-btn-primary"
                            href="{{ route('shops.show', $shop->slug) }}"
                            style="text-decoration: none; min-height: 48px; padding: 0 18px;"
                        >
                            {{ $meta['button_label'] }}
                        </a>
                    </div>
                </article>
            @endforeach
        </div>

        <div style="margin-top: 24px;">
            {{ $shops->links() }}
        </div>
    @endif
</div>
