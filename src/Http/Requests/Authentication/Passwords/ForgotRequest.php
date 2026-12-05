<?php

namespace VanDmade\Cuztomisable\Http\Requests\Authentication\Passwords;

use VanDmade\Cuztomisable\Http\Requests\CuztomisableRequest;
use VanDmade\Cuztomisable\Support\SignInIdentifier;

/**
 * Validates a forgot-password request.
 */
class ForgotRequest extends CuztomisableRequest
{

    public function authorize(): bool
    {
        return true;
    }

    // Which kind it is (email, phone or username) and tidied - SignInIdentifier, one rule shared with the other form
    public function prepareForValidation(): void
    {
        $identified = SignInIdentifier::identify('cuztomisable.account.passwords.reset_with', $this->input('username'));
        $this->merge([
            'type' => $identified['type'],
            'username' => $identified['value'],
        ]);
    }

    public function rules(): array
    {
        return [
            'type' => 'required|in:'.implode(',', SignInIdentifier::types('cuztomisable.account.passwords.reset_with')),
            'username' => 'required'.($this->input('type') == 'email' ? '|email' : ''),
        ];
    }

}
