<?php

namespace VanDmade\Cuztomisable\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class Idempotent
{

    public function handle(Request $request, Closure $next): Response
    {
        $key = trim((string) $request->header(config('cuztomisable.idempotency.header', 'Idempotency-Key')));
        $methods = config('cuztomisable.idempotency.methods', ['POST', 'PUT', 'PATCH', 'DELETE']);
        if ($key === '' || !in_array($request->method(), $methods, true)) {
            return $next($request);
        }
        if (strlen($key) > 255) {
            return response()->json(['message' => __('cuztomisable/global.idempotency.invalid_key')], 422);
        }
        $store = Cache::store(config('cuztomisable.idempotency.store'));
        $cacheKey = 'idempotency:'.($request->user()?->getAuthIdentifier() ?? 'ip-'.$request->ip()).':'.hash('sha256', $key);
        $fingerprint = $this->fingerprint($request);
        // Already done - the same reply again, as long as it's the same request
        if ($saved = $store->get($cacheKey)) {
            return $this->replay($saved, $fingerprint);
        }
        // Only one request works on a key at a time - a repeat arriving meanwhile is told to try again shortly
        $lock = $store->lock($cacheKey.':lock', (int) config('cuztomisable.idempotency.lock_seconds', 30));
        if (!$lock->get()) {
            return response()->json(['message' => __('cuztomisable/global.idempotency.in_progress')], 409)
                ->header('Retry-After', '2');
        }
        try {
            // It may have finished between the first look and taking the lock
            if ($saved = $store->get($cacheKey)) {
                return $this->replay($saved, $fingerprint);
            }
            $response = $next($request);
            if ($response->getStatusCode() < 500) {
                $store->put($cacheKey, [
                    'fingerprint' => $fingerprint,
                    'status' => $response->getStatusCode(),
                    'headers' => ['Content-Type' => $response->headers->get('Content-Type')],
                    'body' => $response->getContent(),
                ], (int) config('cuztomisable.idempotency.ttl_seconds', 86400));
            }
            return $response;
        } finally {
            $lock->release();
        }
    }

    // What makes it the same request - its method, address and body (files by name and size)
    protected function fingerprint(Request $request): string
    {
        $files = collect($request->allFiles())->flatten()
            ->map(fn ($file) => $file->getClientOriginalName().':'.$file->getSize())->sort()->values()->all();
        return hash('sha256', implode('|', [
            $request->method(),
            $request->path(),
            json_encode($request->except([]), JSON_UNESCAPED_SLASHES),
            json_encode($files),
        ]));
    }

    protected function replay(array $saved, string $fingerprint): Response
    {
        if (!hash_equals($saved['fingerprint'], $fingerprint)) {
            return response()->json(['message' => __('cuztomisable/global.idempotency.key_reused')], 422);
        }
        return response($saved['body'], $saved['status'], array_filter($saved['headers']))
            ->header('Idempotent-Replayed', 'true');
    }

}
