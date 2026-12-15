<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property int $user_id
 * @property string $device_id
 * @property string $name
 * @property string $token_hash
 * @property string|null $firmware
 * @property Carbon|null $last_seen_at
 * @property array<int, array{gpio: int, mode: string|null, value: int}>|null $pins
 * @property Carbon|null $status_at
 */
#[Fillable(['user_id', 'device_id', 'name', 'token_hash', 'firmware', 'last_seen_at', 'pins', 'status_at'])]
#[Hidden(['token_hash'])]
class Device extends Model
{
    /** Length of the random device token shown to the user once. */
    public const TOKEN_LENGTH = 64;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'last_seen_at' => 'datetime',
            'status_at' => 'datetime',
            'pins' => 'array',
        ];
    }

    /**
     * A new random device token. Show it to the user once; store only its hash.
     */
    public static function generateToken(): string
    {
        return Str::random(self::TOKEN_LENGTH);
    }

    /**
     * The stored form of a device token.
     */
    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    /**
     * @param  Builder<Device>  $query
     * @return Builder<Device>
     */
    public function scopeOwnedBy(Builder $query, User $user): Builder
    {
        return $query->where('user_id', $user->getKey());
    }

    /**
     * The module counts as online while its last sync is recent enough.
     */
    public function isOnline(): bool
    {
        return $this->last_seen_at !== null
            && $this->last_seen_at->gte(now()->subSeconds((int) config('cloud.offline_after_seconds')));
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<DeviceCommand, $this>
     */
    public function commands(): HasMany
    {
        return $this->hasMany(DeviceCommand::class, 'device_id');
    }
}
