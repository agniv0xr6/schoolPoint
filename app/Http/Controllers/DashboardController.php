<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\FeeStructure;
use App\Models\SchoolClass;
use App\Models\Setting;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Queries\Reports\FeeAnalyticsQuery;
use App\Support\SchoolDays;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function __invoke(FeeAnalyticsQuery $feeAnalytics)
    {
        $user = auth()->user();

        if ($user->isAdmin()) {
            return view('dashboard', $this->adminDashboard($user, $feeAnalytics));
        }

        return view('dashboard', $this->teacherDashboard($user));
    }

    private function adminDashboard(User $user, FeeAnalyticsQuery $feeAnalytics): array
    {
        $today = now()->toDateString();
        $isSchoolDay = SchoolDays::isSchoolDay(Carbon::parse($today), Setting::schoolDays());

        $todayCounts = Attendance::whereDate('date', $today)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $marked = (int) $todayCounts->sum();
        $activeStudents = Student::where('status', 'active')->count();

        $checklist = [
            ['label' => 'messages.settings', 'route' => 'settings.edit', 'done' => (bool) Setting::get('school_name')],
            ['label' => 'messages.classes', 'route' => 'classes.index', 'done' => SchoolClass::where('status', 'active')->exists()],
            ['label' => 'messages.subjects', 'route' => 'subjects.index', 'done' => Subject::exists()],
            ['label' => 'messages.teachers', 'route' => 'teachers.index', 'done' => Teacher::where('status', 'active')->exists()],
            ['label' => 'messages.students', 'route' => 'students.index', 'done' => Student::where('status', 'active')->exists()],
            ['label' => 'messages.fee_structure', 'route' => 'fees.structures.index', 'done' => FeeStructure::where('is_active', true)->exists()],
        ];

        return [
            'user' => $user,
            'stats' => [
                'students' => $activeStudents,
                'teachers' => Teacher::where('status', 'active')->count(),
                'classes' => SchoolClass::where('status', 'active')->count(),
                'subjects' => Subject::count(),
            ],
            'today' => $today,
            'isSchoolDay' => $isSchoolDay,
            'todayCounts' => $todayCounts,
            'marked' => $marked,
            'notMarked' => max(0, $activeStudents - $marked),
            'activeStudents' => $activeStudents,
            'fees' => $feeAnalytics->snapshot(),
            'checklist' => $checklist,
            'allSet' => ! in_array(false, array_column($checklist, 'done'), true),
        ];
    }

    private function teacherDashboard(User $user): array
    {
        $teacher = $user->teacher;
        $today = now()->toDateString();
        $isSchoolDay = SchoolDays::isSchoolDay(Carbon::parse($today), Setting::schoolDays());

        $classes = collect();
        $counts = collect();

        if ($teacher) {
            $classes = SchoolClass::query()
                ->where(function ($query) use ($teacher) {
                    $query->where('class_teacher_id', $teacher->id)
                        ->orWhereHas('classSubjects', fn ($query) => $query->where('teacher_id', $teacher->id));
                })
                ->withCount(['students' => fn ($query) => $query->where('status', 'active')])
                ->orderBy('name')
                ->get();

            $counts = Attendance::whereDate('date', $today)
                ->whereIn('class_id', $classes->pluck('id'))
                ->selectRaw('class_id, status, count(*) as total')
                ->groupBy('class_id', 'status')
                ->get()
                ->groupBy('class_id');
        }

        return [
            'user' => $user,
            'teacher' => $teacher,
            'classes' => $classes,
            'counts' => $counts,
            'today' => $today,
            'isSchoolDay' => $isSchoolDay,
            'markedClasses' => $counts->count(),
            'studentTotal' => (int) $classes->sum('students_count'),
        ];
    }
}
