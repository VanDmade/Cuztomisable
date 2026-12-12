<?php

namespace VanDmade\Cuztomisable\Support;

/**
 * Stars out bad words (cuztomisable.profanity - config/profanity.php) - whole words only, through the usual disguises (numbers and symbols for
 * letters, doubled letters, dots between letters). "You're a b1tch" -> "You're a *****".
 */
class ProfanityFilter
{

    // The disguises - what each stands in for
    protected const LOOKALIKES = ['4' => 'a', '@' => 'a', '3' => 'e', '1' => 'i', '!' => 'i', '|' => 'i', '0' => 'o', '5' => 's', '$' => 's', '7' => 't', '8' => 'b', '9' => 'g'];

    // Endings a listed word can have and still be it
    protected const ENDINGS = ['', 's', 'es', 'ed', 'er', 'ers', 'ing', 'in', 'y', 'ies', 'z'];

    /**
     * $text with every bad word starred out (as long as the word was), and whether any were
     *
     * @return array{text: string, censored: bool}
     */
    public function clean(string $text): array
    {
        $censored = false;
        // A "word": letters, and the symbols that stand in for them, with dots, dashes or underscores between them
        $cleaned = preg_replace_callback('/[\p{L}0-9@$!|]+(?:[._\-*][\p{L}0-9@$!|]+)*/u', function (array $match) use (&$censored) {
            if ($this->isBad($match[0])) {
                $censored = true;
                return str_repeat('*', mb_strlen($match[0]));
            }
            // ! and | stand in for i, but at either end they're more likely punctuation ("sh1t!") - kept, the rest starred
            if (preg_match('/^([!|]*)(.+?)([!|]*)$/us', $match[0], $parts) && $parts[2] !== $match[0] && $this->isBad($parts[2])) {
                $censored = true;
                return $parts[1].str_repeat('*', mb_strlen($parts[2])).$parts[3];
            }
            return $match[0];
        }, $text);
        return ['text' => $cleaned ?? $text, 'censored' => $censored];
    }

    public function isBad(string $word): bool
    {
        $plain = mb_strtolower($word);
        // Dots and dashes between letters ("s.h.i.t") don't hide it
        $plain = preg_replace('/[._\-*]/u', '', $plain);
        // Plain numbers (5k, 10, 2026) aren't words
        if (preg_match('/^[0-9]+[a-z]{0,2}$/', $plain)) {
            return false;
        }
        $plain = strtr($plain, self::LOOKALIKES);
        $plain = preg_replace('/[^a-z]/', '', $plain);
        if ($plain === '') {
            return false;
        }
        // Letters doubled up ("shiiiit") - checked both as it is and squashed, so "ass" (two s's) is still found
        $squashed = preg_replace('/(.)\1+/', '$1', $plain);
        foreach ($this->words() as $bad) {
            $badSquashed = preg_replace('/(.)\1+/', '$1', $bad);
            foreach (self::ENDINGS as $ending) {
                if ($plain === $bad.$ending || $squashed === $badSquashed.$ending || $squashed === $badSquashed.preg_replace('/(.)\1+/', '$1', $ending)) {
                    return true;
                }
            }
        }
        return false;
    }

    /**
     * @return string[]
     */
    protected function words(): array
    {
        return array_map('mb_strtolower', [
            ...config('cuztomisable.profanity.words', []),
            ...config('cuztomisable.profanity.extra', []),
        ]);
    }

}
