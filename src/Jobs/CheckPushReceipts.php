<?php

namespace VanDmade\Cuztomisable\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use VanDmade\Cuztomisable\Services\PushService;

/**
 * Queued job that finds out whether push notifications got through, a while after they were sent.
 */
class CheckPushReceipts implements ShouldQueue
{

    use Queueable;

    public int $tries = 3;

    // Seconds between tries
    public int $backoff = 60;

    /**
     * @param array<string, int> $tickets device ids by the provider's ticket
     */
    public function __construct(
        protected readonly array $tickets
    ) {
    }

    public function handle(PushService $pushService): void
    {
        $pushService->checkReceipts($this->tickets);
    }

}
