<x-filament-panels::page>
    @php
        $shop = $this->getShop();
        $activeChairs = $shop->chairs()->where('is_active', true)->count();
    @endphp

    <div class="space-y-6">
        <div class="rounded-xl border border-gray-200 bg-white p-6 dark:border-white/10 dark:bg-gray-900">
            <h2 class="text-lg font-semibold">Stripe Connect Payouts</h2>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                Status: <strong>{{ $shop->stripe_onboarding_status->value }}</strong> ·
                Charges enabled: <strong>{{ $shop->charges_enabled ? 'Yes' : 'No' }}</strong> ·
                Payouts enabled: <strong>{{ $shop->payouts_enabled ? 'Yes' : 'No' }}</strong>
            </p>
            <div class="mt-4">
                <x-filament::button wire:click="startOnboarding">
                    {{ $shop->stripe_account_id ? 'Continue Stripe Onboarding' : 'Connect Payout Account' }}
                </x-filament::button>
            </div>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-6 dark:border-white/10 dark:bg-gray-900">
            <h2 class="text-lg font-semibold">Shop Subscription (Web Dashboard Only)</h2>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                Current plan: <strong>{{ $shop->subscription_plan_type->value }}</strong> ·
                Active: <strong>{{ $shop->subscribed('default') ? 'Yes' : 'No' }}</strong> ·
                Active chairs: <strong>{{ $activeChairs }}</strong>
            </p>
            <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">
                Subscriptions are configured via Stripe Price IDs in <code>.env</code> and sold on the web dashboard only.
            </p>
            <div class="mt-4 flex flex-wrap gap-3">
                <x-filament::button wire:click="subscribePerChair">
                    Subscribe Per Chair ({{ max(1, $activeChairs) }} chair{{ max(1, $activeChairs) === 1 ? '' : 's' }})
                </x-filament::button>
                <x-filament::button color="gray" wire:click="subscribeWholeShop">
                    Subscribe Whole Shop
                </x-filament::button>
            </div>
        </div>
    </div>
</x-filament-panels::page>
