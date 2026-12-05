<?php
// Idempotency keys (Middleware\Idempotent) - a write sent again (the reply was lost, the app retried) is answered with
// the first one's reply instead of being done twice. The app sends an Idempotency-Key header with every write, the same
// one on each retry (the React package's api/interceptors.ts).
return [
    // The header the key comes in
    'header' => 'Idempotency-Key',
    // How long a reply is kept for its key - a retry after this is treated as new
    'ttl_seconds' => 86400,
    // How long a request holds its key while it's being worked on - a repeat arriving meanwhile is told to try again
    'lock_seconds' => 30,
    // The methods it applies to - reads are safe to repeat anyway
    'methods' => ['POST', 'PUT', 'PATCH', 'DELETE'],
    // Cache store for the replies (null: the app's default) - shared by every server, so a retry landing on another one
    // still finds it
    'store' => null,
];
