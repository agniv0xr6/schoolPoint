<?php

namespace App\Support;

use Carbon\Carbon;

final class SchoolWeek
{
    /**
     * The first school day after the longest non-school run is the start of
     * the school week. Sat-Thu therefore starts on Saturday, Mon-Fri on Monday.
     */
    public static function startOfWeek(Carbon $date, array $schoolDays): Carbon
    {
        $days = array_values(array_unique(array_filter(
            array_map('intval', $schoolDays),
            fn (int $day): bool => $day >= 1 && $day <= 7
        )));

        if ($days === []) {
            $days = [1, 2, 3, 4, 5];
        }

        usort($days, fn (int $a, int $b): int => $a <=> $b);

        if (count($days) === 7) {
            $startDay = 1;
        } else {
            $startDay = $days[0];
            $bestRun = -1;

            foreach ($days as $candidate) {
                $run = 0;
                $day = $candidate;

                do {
                    $day = $day === 1 ? 7 : $day - 1;

                    if (in_array($day, $days, true)) {
                        break;
                    }

                    $run++;
                } while ($run < 7);

                if ($run > $bestRun) {
                    $bestRun = $run;
                    $startDay = $candidate;
                }
            }
        }

        $start = $date->copy()->startOfDay();

        while ($start->dayOfWeekIso !== $startDay) {
            $start->subDay();
        }

        return $start;
    }

    public static function endOfWeek(Carbon $date, array $schoolDays): Carbon
    {
        return self::startOfWeek($date, $schoolDays)->addDays(6)->endOfDay();
    }
}
