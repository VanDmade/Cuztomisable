<?php

namespace VanDmade\Cuztomisable\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use VanDmade\Cuztomisable\Support\ProfanityFilter;

/**
 * Turns away text with a bad word in it (cuztomisable.profanity) - for fields like a name, where starring it out
 * (CuztomisableRequest::$censor) wouldn't make sense.
 *
 *     'name' => ['required', 'string', new NoProfanity],
 */
class NoProfanity implements ValidationRule
{

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_string($value) && app(ProfanityFilter::class)->clean($value)['censored']) {
            $fail(__('cuztomisable/global.form.profanity'));
        }
    }

}
