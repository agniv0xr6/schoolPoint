<?php

namespace App\Queries\Reports;

use App\Models\Attendance;
use App\Models\ClassSubject;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Queries\Attendance\ClassAttendanceSummary;
use App\Queries\Attendance\MonthlyAttendance;
use App\Support\ReportPeriod;
use App\Support\SchoolDays;

class SubjectReportQuery
{
    public function forSubject(Subject $subject, ReportPeriod $period, array $schoolDays): array
    {
        $assignments = ClassSubject::with(['schoolClass.classTeacher.user', 'teacher.user'])
            ->where('subject_id', $subject->id)
            ->get();

        $assignmentsByClass = $assignments->keyBy('class_id');

        $classes = SchoolClass::with('classTeacher.user')
            ->withCount(['students' => fn ($query) => $query->where('status', 'active')])
            ->whereIn('id', $assignments->pluck('class_id'))
            ->orderBy('name')
            ->get();

        $attendanceQuery = new ClassAttendanceSummary;
        $classRows = $classes->map(function (SchoolClass $class) use ($assignmentsByClass, $attendanceQuery, $period, $schoolDays) {
            $assignment = $assignmentsByClass->get($class->id);

            return [
                'class' => $class,
                'subject_teacher' => $assignment?->teacher,
                'attendance' => $attendanceQuery->forClass($class->id, $period->start, $period->end, $schoolDays),
            ];
        });

        $teachers = $assignments->pluck('teacher')
            ->filter()
            ->unique('id')
            ->values();

        $schoolDates = SchoolDays::datesBetween($period->start, $period->end, $schoolDays);
        $schoolDaysCount = count($schoolDates);
        $recordedDays = 0;

        if ($schoolDates !== []) {
            $recordedDays = Attendance::whereIn('class_id', $assignments->pluck('class_id'))
                ->whereBetween('date', [$period->startDate(), min($period->endDate(), now()->toDateString())])
                ->get(['date'])
                ->filter(fn ($row) => in_array($row->date->toDateString(), $schoolDates, true))
                ->map(fn ($row) => $row->date->toDateString())
                ->unique()
                ->count();
        }

        return [
            'classes' => $classRows,
            'monthly' => (new MonthlyAttendance)->forQuery(
                Attendance::whereIn('class_id', $assignments->pluck('class_id')),
                $period->start,
                $period->end,
                $schoolDays
            ),
            'teachers' => $teachers,
            'students' => $classes->sum('students_count'),
            'school_days' => $schoolDaysCount,
            'recorded_days' => $recordedDays,
            'unassigned_classes' => $classRows->filter(fn ($row) => $row['subject_teacher'] === null)->count(),
        ];
    }
}
