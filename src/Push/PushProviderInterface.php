<?php

namespace VanDmade\Cuztomisable\Push;

/**
 * Contract every push notification provider implementation must follow.
 */
interface PushProviderInterface
{

    /**
     * Sends one notification to each token. Throws if the provider couldn't be reached at all, so it's tried again.
     *
     * @param string[] $tokens
     * @param array $data what the app gets when it's tapped - 'url' opens that screen
     * @param ?int $ttl seconds it's still worth delivering for, when a phone's off or has no signal
     * @return array<string, PushResult> by token
     */
    public function send(array $tokens, string $title, string $body, array $data = [], ?int $ttl = null): array;

    /**
     * Whether notifications sent earlier got through. One the provider has no answer for is left out.
     *
     * @param string[] $tickets
     * @return array<string, PushResult> by ticket
     */
    public function receipts(array $tickets): array;

}
