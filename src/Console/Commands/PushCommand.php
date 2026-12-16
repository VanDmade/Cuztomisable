<?php

namespace VanDmade\Cuztomisable\Console\Commands;

use Illuminate\Console\Command;
use VanDmade\Cuztomisable\Models\Push\Device;
use VanDmade\Cuztomisable\Services\PushService;

/**
 * Sends a push notification to one user's phones straight away, and says how it went - for checking it's all set up.
 */
class PushCommand extends Command
{

    protected $signature = 'cuztomisable:push
        {email : Who to send it to}
        {--title=Test notification}
        {--body=Push notifications are working}
        {--url= : The screen it opens when tapped}';

    protected $description = 'Send a test push notification to a user';

    public function handle(PushService $pushService): int
    {
        if (!$pushService->enabled()) {
            $this->error('Push notifications are off - set enabled to true in config/cuztomisable/push.php.');
            return self::FAILURE;
        }
        $user = config('auth.providers.users.model')::where('email', $this->argument('email'))->first();
        if (!$user) {
            $this->error('No user has that email.');
            return self::FAILURE;
        }
        if (!Device::where('user_id', $user->getKey())->exists()) {
            $this->error("They haven't turned notifications on in the app yet, so there's no phone to send it to.");
            return self::FAILURE;
        }
        $results = $pushService->deliver(
            $user->getKey(),
            $this->option('title'),
            $this->option('body'),
            data: array_filter(['url' => $this->option('url')])
        );
        $failed = false;
        foreach ($results as $device => $result) {
            if ($result->successful) {
                $this->info("Phone {$device}: sent");
            } else {
                $failed = true;
                $this->error("Phone {$device}: {$result->error}");
            }
        }
        return $failed ? self::FAILURE : self::SUCCESS;
    }

}
