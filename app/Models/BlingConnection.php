<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $store_id
 * @property string|null $access_token
 * @property string|null $refresh_token
 * @property Carbon|null $expires_at
 * @property Carbon|null $connected_at
 * @property Carbon|null $last_sync_at
 */
class BlingConnection extends Model
{
    protected $fillable = [
        'store_id',
        'access_token',
        'refresh_token',
        'expires_at',
        'connected_at',
        'last_sync_at',
    ];

    protected $hidden = ['access_token', 'refresh_token'];

    protected function casts(): array
    {
        return [
            'access_token' => 'encrypted',
            'refresh_token' => 'encrypted',
            'expires_at' => 'datetime',
            'connected_at' => 'datetime',
            'last_sync_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Store, $this> */
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function isConnected(): bool
    {
        return filled($this->access_token);
    }

    public function tokenExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }
}
