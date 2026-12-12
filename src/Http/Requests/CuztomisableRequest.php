<?php

namespace VanDmade\Cuztomisable\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use VanDmade\Cuztomisable\Concerns\NullsToEmpty;
use VanDmade\Cuztomisable\Support\ProfanityFilter;

/**
 * Shared base FormRequest every Cuztomisable request extends - common validation messages.
 * Renamed from BaseRequest to match the CuztomisableController naming convention.
 *
 * Text fields listed in $censor have bad words starred out once they pass (ProfanityFilter) - validated() and input()
 * give the clean text, original() what was typed and censored() whether anything was starred:
 *
 *     protected array $censor = ['body'];
 *
 * To turn bad language away instead, use the NoProfanity rule.
 */
class CuztomisableRequest extends FormRequest
{

    use NullsToEmpty;

    // Fields (dot notation) to star bad words out of once they pass
    protected array $censor = [];

    // What was typed in each censored field, before it was cleaned
    private array $uncensored = [];

    // The censored fields that had anything starred out
    private array $starred = [];

    // A frontend that sends the literal string "null" for an empty field (FormData can't send a
    // real null) shouldn't fail a `nullable` rule meant for an actually-empty value.
    public function validationData(): array
    {
        return $this->nullsToEmpty(parent::validationData());
    }

    // Cleans the $censor fields - in what validated() returns and in the request itself
    protected function passedValidation(): void
    {
        if (!$this->censor) {
            return;
        }
        $filter = app(ProfanityFilter::class);
        $data = $this->validator->getData();
        foreach ($this->censor as $key) {
            $value = data_get($data, $key);
            if (!is_string($value)) {
                continue;
            }
            $clean = $filter->clean($value);
            $this->uncensored[$key] = $value;
            if ($clean['censored']) {
                $this->starred[] = $key;
                data_set($data, $key, $clean['text']);
                $input = $this->input();
                data_set($input, $key, $clean['text']);
                $this->replace($input);
            }
        }
        $this->validator->setData($data);
    }

    // What was typed in a censored field, before bad words were starred out
    public function original(string $key): mixed
    {
        return $this->uncensored[$key] ?? $this->input($key);
    }

    // Whether anything was starred out of a censored field
    public function censored(string $key): bool
    {
        return in_array($key, $this->starred, true);
    }

    public function messages(): array
    {
        return [
            'required' => __('cuztomisable/global.form.required'),
            'email' => __('cuztomisable/global.form.email'),
            'exists' => __('cuztomisable/global.form.exists'),
            'in' => __('cuztomisable/global.form.in'),
            'boolean' => __('cuztomisable/global.form.boolean'),
            'unique' => __('cuztomisable/global.form.unique'),
            'string' => __('cuztomisable/global.form.string'),
            'min' => __('cuztomisable/global.form.min'),
            'max' => __('cuztomisable/global.form.max'),
            'size' => __('cuztomisable/global.form.phone.size'),
            'image' => __('cuztomisable/global.form.image'),
            'mimes' => __('cuztomisable/global.form.mimes'),
        ];
    }

}
