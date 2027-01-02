<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Shop;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Shop
 */
class ShopResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var array{next_label?: string|null, next_open_starts_at?: string|null, button_label?: string, booked_fraction?: float, min_price_minor?: int|null, min_deposit_minor?: int|null}|null $summary */
        $summary = $this->getAttribute('availability_summary');

        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'address_line1' => $this->address_line1,
            'address_line2' => $this->address_line2,
            'city' => $this->city,
            'region' => $this->region,
            'postal_code' => $this->postal_code,
            'country_code' => $this->country_code,
            'latitude' => $this->latitude !== null ? (float) $this->latitude : null,
            'longitude' => $this->longitude !== null ? (float) $this->longitude : null,
            'timezone' => $this->timezone,
            'currency_code' => $this->currency_code,
            'free_cancellation_cutoff_minutes' => $this->free_cancellation_cutoff_minutes,
            'buffer_minutes' => $this->buffer_minutes,
            'min_notice_minutes' => $this->min_notice_minutes,
            'max_advance_days' => $this->max_advance_days,
            'no_show_grace_minutes' => $this->no_show_grace_minutes,
            'is_published' => $this->is_published,
            'chairs_count' => isset($this->chairs_count) ? (int) $this->chairs_count : null,
            'next_open_label' => $summary['next_label'] ?? null,
            'next_open_starts_at' => $summary['next_open_starts_at'] ?? null,
            'booked_fraction' => $summary['booked_fraction'] ?? null,
            'min_price_minor' => $summary['min_price_minor'] ?? null,
            'min_deposit_minor' => $summary['min_deposit_minor'] ?? null,
            'specialties' => SpecialtyResource::collection($this->whenLoaded('specialties')),
            'services' => ServiceResource::collection($this->whenLoaded('services')),
            'chairs' => ChairResource::collection($this->whenLoaded('chairs')),
            'hours' => ShopHourResource::collection($this->whenLoaded('hours')),
            'photos' => ShopPhotoResource::collection($this->whenLoaded('photos')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
