<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $phone_e164
 * @property string $source
 * @property Carbon|CarbonImmutable|null $opted_out_at
 * @property Carbon|CarbonImmutable|null $opted_in_at
 * @property Carbon|CarbonImmutable|null $created_at
 * @property Carbon|CarbonImmutable|null $updated_at
 */
#[Fillable(['phone_e164', 'source', 'opted_out_at', 'opted_in_at'])]
class SmsOptOut extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'opted_out_at' => 'datetime',
            'opted_in_at' => 'datetime',
        ];
    }

    public function isOptedOut(): bool
    {
        return $this->opted_out_at !== null
            && ($this->opted_in_at === null || $this->opted_out_at->gte($this->opted_in_at));
    }
}
