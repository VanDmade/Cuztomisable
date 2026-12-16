<?php

namespace VanDmade\Cuztomisable\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use VanDmade\Cuztomisable\Services\PushService;

/**
 * Queued job that sends a push notification to one user's phones - use PushService::send() rather than dispatching it.
 */
class SendPush implements ShouldQueue
{

    use Queueable;

    public int $tries = 3;

    // Seconds between tries
    public array $backoff = [10, 60, 300];

    // When it's no longer worth sending - a queue that fell behind drops it instead of sending it late
    protected readonly ?int $expiresAt;

    public function __construct(
        protected readonly int $userId,
        protected readonly string $title,
        protected readonly string $body,
        protected readonly ?string $type = null,
        protected readonly array $data = [],
        ?int $ttl = null
    ) {
        $this->expiresAt = $ttl === null ?
            null : now()->getTimestamp() + $ttl;
        $this->afterCommit();
    }

    public function handle(PushService $pushService): void
    {
        $left = $this->expiresAt === null ?
            null : $this->expiresAt - now()->getTimestamp();
        if ($left !== null && $left <= 0) {
            return;
        }
        $pushService->deliver(
            $this->userId,
            $this->title,
            $this->body,
            $this->type,
            $this->data,
            $left
        );
    }

}
