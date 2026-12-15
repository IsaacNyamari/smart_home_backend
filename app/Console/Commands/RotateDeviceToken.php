<?php

namespace App\Console\Commands;

use App\Models\Device;
use App\Models\User;
use Illuminate\Console\Command;

class RotateDeviceToken extends Command
{
    /**
     * @var string
     */
    protected $signature = 'device:rotate-token {email : Email of the user who owns the device} {device_id : The device_id of the module}';

    /**
     * @var string
     */
    protected $description = 'Issue a new device token for a module. The old token stops working at once.';

    public function handle(): int
    {
        $user = User::query()->where('email', $this->argument('email'))->first();

        if ($user === null) {
            $this->error('No user has that email.');

            return self::FAILURE;
        }

        $device = Device::query()
            ->ownedBy($user)
            ->where('device_id', $this->argument('device_id'))
            ->first();

        if ($device === null) {
            $this->error('That user has no device with that device_id.');

            return self::FAILURE;
        }

        $token = Device::generateToken();
        $device->forceFill(['token_hash' => Device::hashToken($token)])->save();

        $this->info('New device token (shown once; put it in secrets.h as SERVER_TOKEN):');
        $this->line($token);

        return self::SUCCESS;
    }
}
