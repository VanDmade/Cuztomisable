<?php

use VanDmade\Cuztomisable\Push\ExpoPushProvider;

// Push notifications. Merged into config('cuztomisable.push') - the host app's config/cuztomisable/push.php only needs the
// keys it changes. See docs/14-push-notifications.md.
return [
    // Off by default - nothing's sent, and phones aren't registered, until the host app turns it on
    'enabled' => false,
    // PushProviderInterface implementation that sends them - Expo's free push service by default
    'provider' => ExpoPushProvider::class,
    // Only needed with "Enhanced Security for Push Notifications" turned on in the Expo account
    'expo_access_token' => env('EXPO_ACCESS_TOKEN'),
    // Keeps each one sent in push_logs, with whether it was delivered
    'log' => true,
    // Minutes until the provider's asked whether a notification was delivered (Expo has the answer within 15)
    'receipts_after' => 15,
    // The kinds of notification the app sends, each with its own switch in Settings > Notifications. Text values are
    // language keys (or plain text). 'default' is whether it's on for someone who's never touched the switch, e.g.
    // 'results' => ['title' => 'push.results.title', 'description' => 'push.results.description', 'default' => true]
    // 'parent' puts one under another's switch - with 'games' off, nothing with 'parent' => 'games' is sent either
    'types' => [],
];
