<?php

namespace VanDmade\Cuztomisable\Http\Requests;

use Illuminate\Support\Facades\Auth;

/**
 * Validates turning one kind of push notification on or off.
 */
class PushPreferenceRequest extends CuztomisableRequest
{

    public function authorize(): bool
    {
        return Auth::check();
    }

    public function rules(): array
    {
        return [
            'type' => ['required', 'string', 'max:64'],
            'enabled' => ['required', 'boolean'],
        ];
    }

}
