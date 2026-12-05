<?php

namespace VanDmade\Cuztomisable\Http\Requests\Authentication;

use VanDmade\Cuztomisable\Http\Requests\CuztomisableRequest;
use VanDmade\Cuztomisable\Support\SignInIdentifier;

/**
 * Validates a login attempt.
 */
class LoginRequest extends CuztomisableRequest
{

    public function authorize(): bool
    {
        return true;
    }

    // Which kind it is (email, phone or username) and tidied - SignInIdentifier, one rule shared with the other form
    public function prepareForValidation(): void
    {
        $identified = SignInIdentifier::identify('cuztomisable.login.login_with', $this->input('username'));
        $this->merge([
            'type' => $identified['type'],
            'username' => $identified['value'],
        ]);
    }

    public function rules(): array
    {
        // Only the kinds allowed - a username that isn't unique (unique_usernames off) never is
        $params = [
            'type' => 'required|in:'.implode(',', SignInIdentifier::types('cuztomisable.login.login_with')),
            'username' => 'required'.($this->input('type') == 'email' ? '|email' : ''),
            'password' => 'required',
        ];
        if (config('cuztomisable.login.remember', false)) {
            $params['remember'] = 'required|in:0,1';
        }
        return $params;
    }

}
