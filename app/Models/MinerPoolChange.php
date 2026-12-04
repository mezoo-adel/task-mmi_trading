<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $miner_id
 * @property int $user_id
 * @property string $old_pool_url
 * @property string $new_pool_url
 * @property string|null $ip_address
 * @property Carbon|null $created_at
 */
#[Fillable(['user_id', 'old_pool_url', 'new_pool_url', 'ip_address'])]
class MinerPoolChange extends Model
{
    const UPDATED_AT = null;

    /** @return BelongsTo<Miner, $this> */
    public function miner(): BelongsTo
    {
        return $this->belongsTo(Miner::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }
}
