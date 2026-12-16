<?php

namespace VanDmade\Cuztomisable\Push;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Sends push notifications through Expo's push service, which passes them on to Apple and Google.
 * https://docs.expo.dev/push-notifications/sending-notifications/
 */
class ExpoPushProvider implements PushProviderInterface
{

    private const URL = 'https://exp.host/--/api/v2/push';

    // The most Expo takes in one request
    private const MAX_MESSAGES = 100;

    private const MAX_RECEIPTS = 1000;

    public function send(array $tokens, string $title, string $body, array $data = [], ?int $ttl = null): array
    {
        $results = [];
        foreach (array_chunk(array_values($tokens), self::MAX_MESSAGES) as $chunk) {
            $tickets = $this->post('send', array_map(fn(string $token) => array_filter([
                'to' => $token,
                'title' => $title,
                'body' => $body,
                'data' => $data ?: null,
                'ttl' => $ttl,
                'sound' => 'default',
                // Without it Android can hold one back until the phone's next woken
                'priority' => 'high',
                'channelId' => 'default',
            ], fn($value) => $value !== null), $chunk));
            // One ticket for each message, in the same order
            foreach ($chunk as $i => $token) {
                $results[$token] = $this->result(
                    $tickets[$i] ?? [],
                    $tickets[$i]['id'] ?? null
                );
            }
        }
        return $results;
    }

    public function receipts(array $tickets): array
    {
        $results = [];
        foreach (array_chunk(array_values($tickets), self::MAX_RECEIPTS) as $chunk) {
            $receipts = $this->post('getReceipts', ['ids' => $chunk]);
            foreach ($receipts as $ticket => $receipt) {
                $results[$ticket] = $this->result($receipt, $ticket);
            }
        }
        return $results;
    }

    private function result(array $answer, ?string $ticket): PushResult
    {
        $error = $answer['details']['error'] ?? null;
        $successful = ($answer['status'] ?? null) === 'ok';
        return new PushResult(
            $successful,
            $ticket,
            $successful ? null : mb_substr($answer['message'] ?? $error ?? 'No answer from Expo', 0, 255),
            $error === 'DeviceNotRegistered'
        );
    }

    // The answer's data - anything but a success throws, so the job's tried again
    private function post(string $path, array $body): array
    {
        $response = Http::acceptJson()
            ->timeout(15)
            ->when(
                config('cuztomisable.push.expo_access_token'),
                fn(PendingRequest $http, string $token) => $http->withToken($token)
            )
            ->post(self::URL.'/'.$path, $body);
        $data = $response->json('data');
        if ($response->failed() || !is_array($data)) {
            throw new RuntimeException(
                'Expo push '.$path.' failed ('.$response->status().'): '.($response->json('errors.0.message') ?? 'no reason given')
            );
        }
        return $data;
    }

}
