<?php

namespace App\Support;

class PublicContentQuality
{
    /**
     * Common throwaway tokens we never want to surface on the public portal.
     *
     * @var array<int, string>
     */
    private const BLOCKED_TOKENS = [
        'adadad',
        'asdf',
        'qwerty',
        'lorem ipsum',
        'dummy',
        'sample data',
        'test data',
        'fnsuifwufboi',
    ];

    public static function isMeaningful(?string $value, int $minWords = 1): bool
    {
        if (! is_string($value)) {
            return false;
        }

        $text = trim(preg_replace('/\s+/', ' ', $value) ?? '');
        if ($text === '') {
            return false;
        }

        $folded = strtolower($text);

        foreach (self::BLOCKED_TOKENS as $token) {
            if (str_contains($folded, $token)) {
                return false;
            }
        }

        // Block obvious repeated filler: "aaaaaa", "adadadad", "----", "123123123".
        if (preg_match('/(.)\1{4,}/i', $folded) || preg_match('/(..)\1{3,}/i', $folded) || preg_match('/(...)\1{2,}/i', $folded)) {
            return false;
        }

        // Block high consonant density (often indicates keyboard mashing like "fnsuifwufboi")
        if (preg_match('/[^aeiou\s]{6,}/i', $folded)) {
            return false;
        }

        $wordCount = preg_match_all('/[a-z0-9]+(?:[\'-][a-z0-9]+)*/i', $text);
        if (($wordCount ?: 0) < $minWords) {
            return false;
        }

        return true;
    }
}
