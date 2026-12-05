<?php

namespace App\Support;

class Money
{
    public static function normalize(mixed $value): string
    {
        $value = ltrim(trim((string) $value), '+');

        if (! preg_match('/^(?:\d+(?:\.\d{1,2})?|\.\d{1,2})$/', $value)) {
            return '0.00';
        }

        [$whole, $decimal] = array_pad(explode('.', $value, 2), 2, '');
        $whole = ltrim($whole, '0');

        return ($whole === '' ? '0' : $whole).'.'.str_pad($decimal, 2, '0');
    }

    public static function format(mixed $amount, ?string $currency = null): string
    {
        $formatted = number_format((float) $amount, 2);

        return $currency ? $formatted.' '.$currency : $formatted;
    }

    /**
     * Pick the currency that carries the most activity across the supplied
     * maps (billed, collected, outstanding), so multi-currency reports have a
     * sensible headline currency.
     *
     * @param  array<string, string|int|float>  ...$maps
     */
    public static function primary(array ...$maps): ?string
    {
        $currencies = [];

        foreach ($maps as $map) {
            foreach (array_keys($map) as $currency) {
                $currencies[(string) $currency] = true;
            }
        }

        $best = null;
        $bestTotal = -1.0;

        foreach (array_keys($currencies) as $currency) {
            $total = 0.0;

            foreach ($maps as $map) {
                $total += (float) ($map[$currency] ?? 0);
            }

            if ($total > $bestTotal) {
                $bestTotal = $total;
                $best = $currency;
            }
        }

        return $best;
    }
}
