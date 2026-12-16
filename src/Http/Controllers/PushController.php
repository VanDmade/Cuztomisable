<?php

namespace VanDmade\Cuztomisable\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;
use VanDmade\Cuztomisable\Http\Requests\PushDeviceRequest;
use VanDmade\Cuztomisable\Http\Requests\PushPreferenceRequest;
use VanDmade\Cuztomisable\Services\PushService;

/**
 * Push notifications - the phone a user's on, and the kinds they've turned on or off.
 */
class PushController extends CuztomisableController
{

    public function __construct(
        protected readonly PushService $pushService
    ) {
    }

    public function show(Request $request): JsonResponse
    {
        try {
            return $this->success([
                'enabled' => $this->pushService->enabled(),
                'types' => $this->pushService->preferences($request->user()),
            ]);
        } catch (Throwable $error) {
            return $this->error($error);
        }
    }

    public function register(PushDeviceRequest $request): JsonResponse
    {
        try {
            $data = $request->validated();
            if ($this->pushService->enabled()) {
                $this->pushService->register($request->user(), $data['token'], $data['platform'] ?? null);
            }
            return $this->success([
                'enabled' => $this->pushService->enabled(),
            ]);
        } catch (Throwable $error) {
            return $this->error($error);
        }
    }

    public function forget(PushDeviceRequest $request): JsonResponse
    {
        try {
            $this->pushService->forget($request->user(), $request->validated()['token']);
            return $this->success([
                'message' => __('cuztomisable/push.forgotten'),
            ]);
        } catch (Throwable $error) {
            return $this->error($error);
        }
    }

    public function preference(PushPreferenceRequest $request): JsonResponse
    {
        try {
            $data = $request->validated();
            $this->pushService->setPreference($request->user(), $data['type'], (bool) $data['enabled']);
            return $this->success([
                'types' => $this->pushService->preferences($request->user()),
            ]);
        } catch (Throwable $error) {
            return $this->error($error);
        }
    }

}
