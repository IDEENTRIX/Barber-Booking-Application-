<?php

namespace App\Models;

use App\Enums\ExceptionType;
use Carbon\CarbonImmutable;
use Database\Factories\ScheduleExceptionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $shop_id
 * @property int|null $chair_id
 * @property ExceptionType $exception_type
 * @property Carbon|CarbonImmutable $starts_at
 * @property Carbon|CarbonImmutable $ends_at
 * @property bool $is_closed
 * @property string|null $reason
 * @property int|null $created_by_user_id
 * @property Carbon|CarbonImmutable|null $created_at
 * @property Carbon|CarbonImmutable|null $updated_at
 * @property-read Shop $shop
 * @property-read Chair|null $chair
 * @property-read User|null $creator
 */
#[Fillable(['chair_id', 'exception_type', 'starts_at', 'ends_at', 'is_closed', 'reason', 'created_by_user_id'])]
class ScheduleException extends Model
{
    /** @use HasFactory<ScheduleExceptionFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'exception_type' => ExceptionType::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_closed' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Shop, $this>
     */
    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    /**
     * @return BelongsTo<Chair, $this>
     */
    public function chair(): BelongsTo
    {
        return $this->belongsTo(Chair::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }
}
