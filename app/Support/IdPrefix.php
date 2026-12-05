<?php

namespace App\Support;

final class IdPrefix
{
    /**
     * Build a short ID prefix from the school name: schoolPoint -> SP,
     * Green Valley -> GV, Rahma -> RA. Falls back to SP.
     */
    public static function fromSchoolName(?string $name): string
    {
        $name = trim((string) $name);
        $name = preg_replace('/(?<=[a-z0-9])(?=[A-Z])/', ' ', $name) ?? $name;

        $words = preg_split('/[^A-Za-z0-9]+/', $name, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        if ($words === []) {
            return 'SP';
        }

        $prefix = count($words) > 1
            ? implode('', array_map(static fn (string $word): string => mb_substr($word, 0, 1), $words))
            : mb_substr($words[0], 0, 2);

        $prefix = mb_strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $prefix));

        return $prefix !== '' ? mb_substr($prefix, 0, 5) : 'SP';
    }
}
