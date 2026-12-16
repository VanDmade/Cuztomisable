<?php

namespace VanDmade\Cuztomisable\Services;

use Exception;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use VanDmade\Cuztomisable\Jobs\CheckPushReceipts;
use VanDmade\Cuztomisable\Jobs\SendPush;
use VanDmade\Cuztomisable\Models\Logs\Push as PushLog;
use VanDmade\Cuztomisable\Models\Push\Device;
use VanDmade\Cuztomisable\Models\Push\Preference;
use VanDmade\Cuztomisable\Push\PushProviderInterface;
use VanDmade\Cuztomisable\Push\PushResult;

/**
 * Push notifications - the phones a user gets them on, the kinds they've turned on or off, and sending. The host app
 * decides what to send and when; it only ever needs send(). See docs/14-push-notifications.md.
 */
class PushService
{

    public function __construct(
        protected readonly PushProviderInterface $provider
    ) {
    }

    public function enabled(): bool
    {
        return (bool) config('cuztomisable.push.enabled', false);
    }

    /**
     * Sends a notification to a user, or each of several, on every phone they're signed in on. Queued (after the current
     * transaction, if there is one) - anyone without a phone registered, or who's turned $type off, gets nothing.
     *
     * @param Model|int|iterable<Model|int> $users
     * @param ?string $type a key of config('cuztomisable.push.types') - null for one nobody can turn off
     * @param array $data what the app gets when it's tapped - 'url' opens that screen
     * @param ?int $ttl seconds it's still worth getting for - after that it's dropped rather than arriving late
     * @return int how many users have a phone for it to go to
     */
    public function send(
        Model|int|iterable $users,
        string $title,
        string $body,
        ?string $type = null,
        array $data = [],
        ?int $ttl = null
    ): int {
        if ($type !== null && !isset($this->types()[$type])) {
            throw new InvalidArgumentException("Push notification type [{$type}] isn't in cuztomisable.push.types.");
        }
        if (!$this->enabled()) {
            return 0;
        }
        $ids = collect(is_iterable($users) ? $users : [$users])
            ->map(fn(Model|int $user) => $user instanceof Model ? (int) $user->getKey() : $user)
            ->unique();
        $ids = Device::whereIn('user_id', $ids)->distinct()->pluck('user_id');
        foreach ($ids as $id) {
            SendPush::dispatch($id, $title, $body, $type, $data, $ttl);
        }
        return $ids->count();
    }

    /**
     * Sends one now, rather than queueing it - what the SendPush job runs. A phone that can't be reached any more is
     * forgotten, and the rest are checked on later (CheckPushReceipts).
     *
     * @return array<int, PushResult> by device id
     */
    public function deliver(int $userId, string $title, string $body, ?string $type = null, array $data = [], ?int $ttl = null): array
    {
        if (!$this->enabled() || !$this->wants($userId, $type)) {
            return [];
        }
        $devices = Device::where('user_id', $userId)->pluck('id', 'token');
        if ($devices->isEmpty()) {
            return [];
        }
        $sent = $this->provider->send($devices->keys()->all(), $title, $body, $data, $ttl);
        $results = [];
        $tickets = [];
        foreach ($sent as $token => $result) {
            $device = $devices[$token];
            $results[$device] = $result;
            if (config('cuztomisable.push.log', true)) {
                PushLog::create([
                    'user_id' => $userId,
                    'push_device_id' => $device,
                    'type' => $type,
                    'title' => $title,
                    'body' => $body,
                    'data' => $data ?: null,
                    'status' => $result->successful ? PushLog::SENT : PushLog::FAILED,
                    'error' => $result->error,
                    'ticket' => $result->ticket,
                ]);
            }
            if ($result->unregistered) {
                Device::whereKey($device)->delete();
            } elseif ($result->successful && $result->ticket) {
                $tickets[$result->ticket] = $device;
            }
        }
        if ($tickets) {
            CheckPushReceipts::dispatch($tickets)
                ->delay(now()->addMinutes((int) config('cuztomisable.push.receipts_after', 15)));
        }
        return $results;
    }

    /**
     * Finds out whether notifications sent earlier got through, and forgets the phones that can't be reached any more.
     *
     * @param array<string, int> $tickets device ids by ticket
     */
    public function checkReceipts(array $tickets): void
    {
        foreach ($this->provider->receipts(array_keys($tickets)) as $ticket => $result) {
            PushLog::where('ticket', $ticket)->update([
                'status' => $result->successful ? PushLog::DELIVERED : PushLog::FAILED,
                'error' => $result->error,
            ]);
            if ($result->unregistered && isset($tickets[$ticket])) {
                Device::whereKey($tickets[$ticket])->delete();
            }
        }
    }

    /* ---------------- Phones ---------------- */

    // A phone belongs to whoever's signed in on it - signing in as someone else moves it to them
    public function register(Model $user, string $token, ?string $platform = null): Device
    {
        return Device::updateOrCreate(['token' => $token], [
            'user_id' => $user->getKey(),
            'platform' => $platform,
            'last_seen_at' => now(),
        ]);
    }

    public function forget(Model $user, string $token): void
    {
        Device::where('user_id', $user->getKey())->where('token', $token)->delete();
    }

    /* ---------------- What they get ---------------- */

    public function types(): array
    {
        return (array) config('cuztomisable.push.types', []);
    }

    // Each type with whether it's on for $user - the switches in Settings > Notifications
    public function preferences(Model $user): array
    {
        $saved = Preference::where('user_id', $user->getKey())->pluck('enabled', 'type');
        return collect($this->types())->map(fn(array $type, string $key) => [
            'key' => $key,
            // The heading it's shown under
            'group' => isset($type['group']) ? __($type['group']) : null,
            'title' => __($type['title']),
            'description' => isset($type['description']) ? __($type['description']) : null,
            // Its switch does nothing while its parent's is off
            'parent' => $type['parent'] ?? null,
            'enabled' => (bool) ($saved[$key] ?? $type['default'] ?? true),
        ])->values()->all();
    }

    public function setPreference(Model $user, string $type, bool $enabled): void
    {
        if (!isset($this->types()[$type])) {
            throw new Exception(__('cuztomisable/push.errors.type'), 404);
        }
        Preference::updateOrCreate(['user_id' => $user->getKey(), 'type' => $type], ['enabled' => $enabled]);
    }

    protected function wants(int $userId, ?string $type): bool
    {
        if ($type === null) {
            return true;
        }
        $settings = $this->types()[$type] ?? [];
        $saved = Preference::where('user_id', $userId)->where('type', $type)->first();
        return ($saved?->enabled ?? (bool) ($settings['default'] ?? true)) && $this->wants($userId, $settings['parent'] ?? null);
    }

}
