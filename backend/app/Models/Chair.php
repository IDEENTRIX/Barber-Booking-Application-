<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\ChairFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $shop_id
 * @property int|null $barber_user_id
 * @property string $display_name
 * @property bool $is_active
 * @property int $sort_order
 * @property Carbon|CarbonImmutable|null $created_at
 * @property Carbon|CarbonImmutable|null $updated_at
 * @property Carbon|CarbonImmutable|null $deleted_at
 * @property-read Shop $shop
 * @property-read User|null $barber
 */
#[Fillable(['barber_user_id', 'display_name', 'is_active', 'sort_order'])]
class Chair extends Model
{
    /** @use HasFactory<ChairFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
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
     * @return BelongsTo<User, $this>
     */
    public function barber(): BelongsTo
    {
        return $this->belongsTo(User::class, 'barber_user_id');
    }
}
