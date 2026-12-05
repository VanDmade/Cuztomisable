<?php

namespace VanDmade\Cuztomisable\Support;

use VanDmade\Cuztomisable\Models\Users\User;

/**
 * What someone types to say who they are - on the login form (cuztomisable.login.login_with) and when they've
 * forgotten their password (cuztomisable.account.passwords.reset_with). One rule for both:
 *
 *   - email and phone, each when its setting is on;
 *   - username only when both are off, AND usernames are unique (cuztomisable.login.unique_usernames) - a username
 *     that isn't unique can't say who they are, so it's never accepted.
 */
class SignInIdentifier
{

    /**
     * The kinds accepted under $setting - 'cuztomisable.login.login_with' or 'cuztomisable.account.passwords.reset_with'.
     *
     * @return array<int, string>
     */
    public static function types(string $setting): array
    {
        $types = array_keys(array_filter([
            'email' => (bool) config("{$setting}.email", false),
            'phone' => (bool) config("{$setting}.phone", false),
        ]));
        if (!$types && User::usernamesAreUnique()) {
            $types[] = 'username';
        }
        return $types;
    }

    /**
     * Whether $input is a phone number or an email, whatever the sign-in settings - for anything that takes either
     * (an invite sent to someone, say). Tidied the same way: a phone without its punctuation, an email in lower case.
     *
     * @return array{type: string, value: string}
     */
    public static function detect(mixed $input): array
    {
        $value = trim((string) $input);
        $digits = str_replace(['/', '_', '-', '(', ')', ' ', '.'], '', $value);
        if (!str_contains($value, '@') && $digits !== '' && is_numeric(ltrim($digits, '+'))) {
            return ['type' => 'phone', 'value' => ltrim($digits, '+')];
        }
        return ['type' => 'email', 'value' => strtolower($value)];
    }

    /**
     * Works out which kind $input is and tidies it - a phone number without its punctuation, an email in lower case.
     * Anything that isn't a phone number is treated as an email when phones are on.
     *
     * @return array{type: string, value: string}
     */
    public static function identify(string $setting, mixed $input): array
    {
        $types = self::types($setting);
        $value = trim((string) $input);
        $digits = str_replace(['/', '_', '-', '(', ')', ' ', '.'], '', $value);
        if (in_array('phone', $types, true) && !str_contains($value, '@') && is_numeric(ltrim($digits, '+'))) {
            return ['type' => 'phone', 'value' => $digits];
        }
        if (in_array('email', $types, true) || !in_array('username', $types, true)) {
            return ['type' => 'email', 'value' => strtolower($value)];
        }
        return ['type' => 'username', 'value' => $value];
    }

}
