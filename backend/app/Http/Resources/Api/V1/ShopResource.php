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
            'is_published' => $this->is_published,
            'specialties' => SpecialtyResource::collection($this->whenLoaded('specialties')),
            'services' => ServiceResource::collection($this->whenLoaded('services')),
            'chairs' => ChairResource::collection($this->whenLoaded('chairs')),
            'hours' => ShopHourResource::collection($this->whenLoaded('hours')),
            'photos' => ShopPhotoResource::collection($this->whenLoaded('photos')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
