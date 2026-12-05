<?php

namespace App\Queries\Attendance;

use App\Models\Attendance;
use App\Models\Student;
use App\Support\SchoolDays;
use Carbon\Carbon;

class ClassAttendanceSummary
{
    public function forClass(int $classId, Carbon $start, Carbon $end, array $schoolDays): array
    {
        $students = Student::where('class_id', $classId)
            ->where(function ($query) use ($start, $end) {
                $query->where('status', 'active')
                    ->orWhereHas('attendances', fn ($query) => $query->whereBetween('date', [$start->toDateString(), $end->toDateString()]));
            })
            ->orderBy('first_name')
            ->get();

        $summary = new StudentAttendanceSummary();
        $rows = $students->map(fn (Student $student) => [
            'student' => $student,
            'summary' => $summary->forStudent($student, $start, $end, $schoolDays),
        ]);

        $present = $rows->sum(fn ($row) => $row['summary']['present']);
        $absent = $rows->sum(fn ($row) => $row['summary']['absent']);
        $late = $rows->sum(fn ($row) => $row['summary']['late']);
        $recorded = $present + $absent + $late;
        $schoolDayCount = SchoolDays::countBetween($start, $end, $schoolDays);
        $validDates = SchoolDays::datesBetween($start, $end, $schoolDays);
        $recordedDays = 0;

        if ($validDates !== []) {
            $recordedDays = Attendance::where('class_id', $classId)
                ->whereBetween('date', [$start->toDateString(), min($end->toDateString(), now()->toDateString())])
                ->get(['date'])
                ->filter(fn ($row) => in_array($row->date->toDateString(), $validDates, true))
                ->map(fn ($row) => $row->date->toDateString())
                ->unique()
                ->count();
        }

        return [
            'students' => $rows,
            'present' => $present,
            'absent' => $absent,
            'late' => $late,
            'recorded' => $recorded,
            'recorded_days' => $recordedDays,
            'school_days' => $schoolDayCount,
            'percentage' => $recorded > 0 ? round((($present + $late) / $recorded) * 100, 1) : 0.0,
        ];
    }
}
