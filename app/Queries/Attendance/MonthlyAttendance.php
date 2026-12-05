<?php

namespace App\Queries\Attendance;

use App\Support\SchoolDays;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

final class MonthlyAttendance
{
    /**
     * @return array<int, array{label: string, present: int, late: int, absent: int, recorded: int, rate: float}>
     */
    public function forQuery(Builder $query, Carbon $start, Carbon $end, array $schoolDays): array
    {
        $today = now()->startOfDay();
        $end = $end->copy()->endOfDay();

        if ($end->gt($today)) {
            $end = $today->copy()->endOfDay();
        }

        if ($end->lt($start)) {
            return [];
        }

        $rows = $query->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->get(['date', 'status'])
            ->filter(fn ($row) => SchoolDays::isSchoolDay($row->date, $schoolDays) && $row->date->lte($today));

        $months = [];
        $cursor = $start->copy()->startOfMonth();
        $last = $end->copy()->startOfMonth();

        while ($cursor->lte($last)) {
            $months[$cursor->format('Y-m')] = [
                'label' => $cursor->format('M'),
                'present' => 0,
                'late' => 0,
                'absent' => 0,
                'recorded' => 0,
                'rate' => 0.0,
            ];
            $cursor->addMonth();
        }

        foreach ($rows as $row) {
            $key = $row->date->format('Y-m');

            if (! isset($months[$key]) || ! in_array($row->status, ['present', 'late', 'absent'], true)) {
                continue;
            }

            $months[$key][$row->status]++;
            $months[$key]['recorded']++;
        }

        foreach ($months as &$month) {
            $month['rate'] = $month['recorded'] > 0
                ? round((($month['present'] + $month['late']) / $month['recorded']) * 100, 1)
                : 0.0;
        }

        return array_values($months);
    }
}
