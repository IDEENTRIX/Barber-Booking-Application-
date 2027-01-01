<div>
    <div class="card" style="margin-bottom: 28px; padding: 20px 24px; background: var(--surface);">
        <div style="display: grid; gap: 14px; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); align-items: end;">
            <div>
                <label for="search-city">City</label>
                <input id="search-city" type="text" wire:model.live.debounce.300ms="city" placeholder="Austin, Dallas, Chicago…">
            </div>
            <div>
                <label for="search-specialty">Specialty</label>
                <select id="search-specialty" wire:model.live="specialty">
                    <option value="">All specialties</option>
                    @foreach($specialties as $item)
                        <option value="{{ $item->slug }}">{{ $item->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <button type="button" class="btn btn-outline" wire:click="resetFilters">Reset</button>
            </div>
        </div>

        @if($specialties->isNotEmpty())
            <div style="margin-top: 16px; padding-top: 14px; border-top: 1px solid var(--rule); display: flex; flex-wrap: wrap; align-items: center;">
                <span class="mono muted" style="font-size: 0.68rem; margin-right: 12px; letter-spacing: 0.1em; text-transform: uppercase;">Filter:</span>
                <button type="button" wire:click="$set('specialty', '')" class="chip {{ $specialty === '' ? 'chip-active' : '' }}">All</button>
                @foreach($specialties as $item)
                    <button
                        type="button"
                        wire:click="$set('specialty', '{{ $item->slug }}')"
                        class="chip {{ $specialty === $item->slug ? 'chip-active' : '' }}"
                    >{{ $item->name }}</button>
                @endforeach
            </div>
        @endif
    </div>

    <div wire:loading.delay class="mono muted" role="status" aria-live="polite" style="margin-bottom: 14px; font-size: 0.78rem; letter-spacing: 0.08em; text-transform: uppercase;">
        Updating directory…
    </div>

    @if($shops->isEmpty())
        <div class="card" style="text-align: center; padding: 64px 24px;">
            <h3 class="serif" style="margin: 0 0 8px; font-size: 2rem;">No studios match that filter.</h3>
            <p class="muted" style="margin: 0 0 22px;">Clear your city or choose another specialty to view open chairs.</p>
            <button type="button" class="btn btn-primary" wire:click="resetFilters">Show All Studios</button>
        </div>
    @else
        <div class="grid">
            @foreach($shops as $shop)
                @php
                    $minPrice = $shop->services->min('price_minor');
                @endphp
                <article class="shop-card">
                    <div class="shop-card-img">
                        <span class="tag-mono">{{ $shop->city }}</span>
                        <span class="tag-mono" style="background: var(--ink); color: var(--paper);">
                            {{ $shop->chairs_count ?? 1 }} {{ ($shop->chairs_count ?? 1) === 1 ? 'Chair' : 'Chairs' }}
                        </span>
                    </div>
                    <div class="shop-card-body">
                        <h3 class="serif" style="margin: 0 0 4px; font-size: 1.75rem; line-height: 1.08;">
                            <a href="{{ route('shops.show', $shop->slug) }}" style="text-decoration: none; color: var(--ink);">
                                {{ $shop->name }}
                            </a>
                        </h3>
                        <p class="mono muted" style="margin: 0 0 12px; font-size: 0.74rem; text-transform: uppercase; letter-spacing: 0.05em;">
                            {{ $shop->address_line1 }} · {{ $shop->city }}
                        </p>
                        @if($shop->description)
                            <p style="margin: 0 0 14px; font-size: 0.9rem; color: var(--ink-soft);">
                                {{ \Illuminate\Support\Str::limit($shop->description, 95) }}
                            </p>
                        @endif
                        <div style="margin-bottom: 10px;">
                            @foreach($shop->specialties as $spec)
                                <span class="chip" style="cursor: default; padding: 3px 10px; font-size: 0.68rem;">{{ $spec->name }}</span>
                            @endforeach
                        </div>
                        <div class="card-foot">
                            <div>
                                @if($minPrice !== null)
                                    <span class="mono muted" style="font-size: 0.66rem; display: block; text-transform: uppercase; letter-spacing: 0.08em;">From</span>
                                    <strong class="mono" style="font-size: 1rem;">{{ \App\Support\MoneyFormatter::format((int) $minPrice, $shop->currency_code) }}</strong>
                                @else
                                    <span class="mono muted" style="font-size: 0.74rem;">View Menu</span>
                                @endif
                            </div>
                            <a class="btn btn-primary" href="{{ route('shops.show', $shop->slug) }}" style="min-height: 40px; padding: 0 16px;">
                                Reserve &rarr;
                            </a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        <div style="margin-top: 28px;">
            {{ $shops->links() }}
        </div>
    @endif
</div>
