<?php

namespace App\Livewire;

use App\Models\Shop;
use App\Models\Specialty;
use App\Services\ShopAvailabilitySummaryService;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class ShopSearch extends Component
{
    use WithPagination;

    public string $city = '';

    public string $specialty = '';

    public function updatingCity(): void
    {
        $this->resetPage();
    }

    public function updatingSpecialty(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->city = '';
        $this->specialty = '';
        $this->resetPage();
    }

    public function render(ShopAvailabilitySummaryService $summaryService): View
    {
        $query = Shop::query()
            ->where('is_published', true)
            ->with([
                'specialties',
                'photos',
                'services' => fn ($q) => $q->where('is_active', true),
            ])
            ->withCount(['chairs' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('name');

        if (trim($this->city) !== '') {
            $cityLower = strtolower(trim($this->city));
            $query->whereRaw('LOWER(city) = ?', [$cityLower]);
        }

        if ($this->specialty !== '') {
            $slug = strtolower($this->specialty);
            $query->whereHas('specialties', fn ($q) => $q->where('slug', $slug));
        }

        $shops = $query->paginate(12);
        $shopMeta = [];

        foreach ($shops as $shop) {
            $shopMeta[$shop->id] = $summaryService->summarize($shop);
        }

        return view('livewire.shop-search', [
            'shops' => $shops,
            'shopMeta' => $shopMeta,
            'specialties' => Specialty::query()->orderBy('sort_order')->get(),
        ]);
    }
}
