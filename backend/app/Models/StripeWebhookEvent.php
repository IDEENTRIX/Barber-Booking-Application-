<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $stripe_event_id
 * @property string $event_type
 * @property string $source
 * @property array<string, mixed> $payload
 * @property string $status
 * @property string|null $error_message
 * @property Carbon|CarbonImmutable $received_at
 * @property Carbon|CarbonImmutable|null $processed_at
 */
#[Fillable([
    'stripe_event_id',
    'event_type',
    'source',
    'payload',
    'status',
    'error_message',
    'received_at',
    'processed_at',
])]
class StripeWebhookEvent extends Model
{
    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'received_at' => 'immutable_datetime',
            'processed_at' => 'immutable_datetime',
        ];
    }
}
