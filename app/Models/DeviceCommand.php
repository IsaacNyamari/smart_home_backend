<?php

namespace App\Models;

use App\Enums\CommandState;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A command queued for one module, handed out on its next sync.
 *
 * @property string $id
 * @property int $device_id
 * @property array<string, mixed> $command
 * @property CommandState $state
 * @property array<string, mixed>|null $result
 * @property Carbon|null $created_at
 * @property Carbon|null $delivered_at
 * @property Carbon|null $completed_at
 * @property Carbon|null $expired_at
 */
#[Fillable(['id', 'device_id', 'command', 'state'])]
class DeviceCommand extends Model
{
    use HasUuids;

    /**
     * Commands the cloud accepts (contract section 5). AUTH and HELLO are never allowed.
     *
     * @var list<string>
     */
    public const ALLOWED = [
        'DEVICE_INFO',
        'GET_STATUS',
        'PING',
        'CONFIGURE_PIN',
        'CLEAR_PIN',
        'SET_OUTPUT',
        'SET_PWM',
        'SEND_IR',
        'DISPENSE',
        'RESET',
        'SET_LINK',
    ];

    protected $table = 'commands';

    /** Microsecond precision, so queue order is stable within one second. */
    protected $dateFormat = 'Y-m-d H:i:s.u';

    public $incrementing = false;

    protected $keyType = 'string';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'command' => 'array',
            'result' => 'array',
            'state' => CommandState::class,
            'created_at' => 'datetime',
            'delivered_at' => 'datetime',
            'completed_at' => 'datetime',
            'expired_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Device, $this>
     */
    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class, 'device_id');
    }
}
