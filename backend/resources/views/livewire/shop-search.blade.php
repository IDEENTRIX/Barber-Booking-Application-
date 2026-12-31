<div>
    <div class="card" style="margin-bottom: 24px; background: linear-gradient(180deg, rgba(25,25,32,0.96), rgba(18,18,22,0.96));">
        <div style="display: grid; gap: 14px; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); align-items: end;">
            <div>
                <label for="search-city">City</label>
                <input id="search-city" type="text" wire:model.live.debounce.300ms="city" placeholder="Search city (e.g. Austin)">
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
            <div style="display: flex; gap: 10px;">
                <button type="button" class="btn btn-outline" wire:click="resetFilters" style="width: 100%;">Reset filters</button>
            </div>
        </div>

        @if($specialties->isNotEmpty())
            <div style="margin-top: 14px; padding-top: 14px; border-top: 1px solid var(--border); display: flex; flex-wrap: wrap; align-items: center; gap: 4px;">
                <span class="muted" style="font-size: 0.78rem; margin-right: 8px; text-transform: uppercase; letter-spacing: 0.08em;">Popular:</span>
                <button
                    type="button"
                    wire:click="$set('specialty', '')"
                    class="chip {{ $specialty === '' ? 'chip-active' : '' }}"
                >All</button>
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

    <div wire:loading.delay class="muted" role="status" aria-live="polite" style="margin-bottom: 14px;">
        Updating available shops…
    </div>

    @if($shops->isEmpty())
        <div class="card" style="text-align: center; padding: 56px 24px;">
            <h3 class="serif" style="margin: 0 0 8px; font-size: 1.4rem;">No barbershops matched</h3>
            <p class="muted" style="margin: 0 0 20px;">Try clearing your city or picking a different specialty.</p>
            <button type="button" class="btn btn-primary" wire:click="resetFilters">Show all shops</button>
        </div>
    @else
        <div class="grid">
            @foreach($shops as $shop)
                <article class="card card-hover shop-card">
                    <div class="shop-card-media">
                        <span class="badge-city">{{ $shop->city }}</span>
                        <span class="badge-city" style="border-color: var(--border-gold); color: var(--accent);">{{ $shop->timezone }}</span>
                    </div>
                    <div class="shop-card-body">
                        <h3 class="serif" style="margin: 0 0 6px; font-size: 1.3rem;">
                            <a href="{{ route('shops.show', $shop->slug) }}" style="color: var(--text); text-decoration: none;">
                                {{ $shop->name }}
                            </a>
                        </h3>
                        <p class="muted" style="margin: 0 0 12px; font-size: 0.9rem;">
                            {{ $shop->address_line1 }}, {{ $shop->city }}
                        </p>
                        @if($shop->description)
                            <p class="muted" style="margin: 0 0 14px; font-size: 0.87rem;">
                                {{ \Illuminate\Support\Str::limit($shop->description, 95) }}
                            </p>
                        @endif
                        <div style="margin-bottom: 16px;">
                            @foreach($shop->specialties as $spec)
                                <span class="chip" style="cursor: default;">{{ $spec->name }}</span>
                            @endforeach
                        </div>
                        <div style="margin-top: auto;">
                            <a class="btn btn-primary" href="{{ route('shops.show', $shop->slug) }}" style="width: 100%;">
                                View Services &amp; Book
                            </a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        <div style="margin-top: 24px;">
            {{ $shops->links() }}
        </div>
    @endif
</div>
