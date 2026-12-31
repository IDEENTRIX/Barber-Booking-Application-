<x-filament-panels::page>
    <form wire:submit="save" class="space-y-4">
        <div class="rounded-xl border border-gray-200 bg-white p-6 dark:border-white/10 dark:bg-gray-900">
            <div class="space-y-4">
                @foreach($days as $day => $row)
                    <div class="flex flex-wrap items-center gap-4 border-b border-gray-100 pb-3 last:border-b-0 dark:border-white/10">
                        <div class="w-28 font-medium">{{ $row['label'] }}</div>
                        <label class="flex items-center gap-2 text-sm">
                            <input type="checkbox" wire:model.live="days.{{ $day }}.is_closed">
                            Closed
                        </label>
                        @if(!$row['is_closed'])
                            <div class="flex items-center gap-2">
                                <input type="time" wire:model="days.{{ $day }}.open_time" aria-label="{{ $row['label'] }} open time" class="rounded-lg border-gray-300 dark:bg-gray-800">
                                <span>to</span>
                                <input type="time" wire:model="days.{{ $day }}.close_time" aria-label="{{ $row['label'] }} close time" class="rounded-lg border-gray-300 dark:bg-gray-800">
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>

        <div>
            <x-filament::button type="submit">Save Weekly Hours</x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
