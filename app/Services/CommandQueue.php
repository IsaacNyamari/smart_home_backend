<?php

namespace App\Services;

use App\Enums\CommandState;
use App\Models\Device;
use App\Models\DeviceCommand;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * The per-device command queue: queueing, handing out on sync, expiry and results.
 */
class CommandQueue
{
    /**
     * Queue a command for a module. The caller has already checked that the module is online.
     *
     * @param  array<string, mixed>  $command  The command fields, without the server-added ones.
     */
    public function enqueue(Device $device, array $command): DeviceCommand
    {
        return DeviceCommand::query()->create([
            'id' => (string) Str::uuid(),
            'device_id' => $device->getKey(),
            'command' => $command,
            'state' => CommandState::Queued,
        ]);
    }

    /**
     * Hand out up to $limit queued commands for this device, oldest first, marking each delivered.
     *
     * @return Collection<int, DeviceCommand>
     */
    public function claim(Device $device, int $limit): Collection
    {
        $this->expireStale();

        $candidates = DeviceCommand::query()
            ->where('device_id', $device->getKey())
            ->where('state', CommandState::Queued->value)
            ->orderBy('created_at')
            ->limit($limit)
            ->get();

        $claimed = new Collection;

        foreach ($candidates as $candidate) {
            // Conditional update: if another sync got this command first, skip it.
            $now = now();
            $updated = DeviceCommand::query()
                ->whereKey($candidate->getKey())
                ->where('state', CommandState::Queued->value)
                ->update([
                    'state' => CommandState::Delivered->value,
                    'delivered_at' => $now,
                    'updated_at' => $now,
                ]);

            if ($updated === 1) {
                $candidate->state = CommandState::Delivered;
                $claimed->push($candidate);
            }
        }

        return $claimed;
    }

    /**
     * Drop commands that stayed queued longer than the expiry window. They end as done
     * with no result, which the app reads as TIMEOUT.
     */
    public function expireStale(): int
    {
        $now = now();
        $cutoff = $now->copy()->subSeconds((int) config('cloud.command_expiry_seconds'));

        $stale = DeviceCommand::query()
            ->where('state', CommandState::Queued->value)
            ->where('created_at', '<', $cutoff);

        // Check with a read first: the long-poll calls this every ~250 ms, and a write
        // on every pass would hold the database write lock for nothing.
        if (! $stale->exists()) {
            return 0;
        }

        return $stale->update([
            'state' => CommandState::Done->value,
            'expired_at' => $now,
            'completed_at' => $now,
            'updated_at' => $now,
        ]);
    }

    /**
     * Wait up to $seconds for a command to finish. Returns its result, or null if it timed out
     * or expired without a result.
     *
     * @return array<string, mixed>|null
     */
    public function awaitResult(DeviceCommand $command, float $seconds): ?array
    {
        $deadline = microtime(true) + $seconds;
        $interval = (int) config('cloud.poll_interval_milliseconds') * 1000;

        while (true) {
            $state = DeviceCommand::query()->whereKey($command->getKey())->first();

            if ($state === null) {
                return null;
            }

            if ($state->state === CommandState::Done) {
                return $state->result;
            }

            $remaining = ($deadline - microtime(true)) * 1000000;

            if ($remaining <= 0) {
                return $this->giveUp($command);
            }

            usleep((int) min($interval, $remaining));
        }
    }

    /**
     * The app's wait ended without an answer. If the command is still queued, expire it in the same
     * step: a single conditional UPDATE (state is still queued), so a sync can never hand it out
     * after the app has been told TIMEOUT. A command already delivered cannot be recalled; the app
     * still gets TIMEOUT for it. If the answer arrived in the meantime, that answer is returned.
     *
     * @return array<string, mixed>|null
     */
    private function giveUp(DeviceCommand $command): ?array
    {
        $now = now();

        $expired = DeviceCommand::query()
            ->whereKey($command->getKey())
            ->where('state', CommandState::Queued->value)
            ->update([
                'state' => CommandState::Done->value,
                'expired_at' => $now,
                'completed_at' => $now,
                'updated_at' => $now,
            ]);

        if ($expired === 1) {
            return null;
        }

        $latest = DeviceCommand::query()->whereKey($command->getKey())->first();

        return $latest?->state === CommandState::Done ? $latest->result : null;
    }

    /**
     * Store the module's answer to a command. Results for unknown or finished commands are ignored.
     *
     * @param  array<string, mixed>  $result  Validated: status, reply and/or error.
     */
    public function recordResult(Device $device, string $commandId, array $result): void
    {
        $now = now();

        DeviceCommand::query()
            ->whereKey($commandId)
            ->where('device_id', $device->getKey())
            ->where('state', '!=', CommandState::Done->value)
            ->update([
                'state' => CommandState::Done->value,
                'result' => json_encode($result, JSON_THROW_ON_ERROR),
                'completed_at' => $now,
                'updated_at' => $now,
            ]);
    }
}
