@php
    $classRows = $report['classes'];
    $rowRate = static function (array $row): float {
        $attendance = $row['attendance'] ?? [];
        $present = (int) ($attendance['present'] ?? 0);
        $late = (int) ($attendance['late'] ?? 0);
        $absent = (int) ($attendance['absent'] ?? 0);
        $marked = $present + $late + $absent;

        return $marked > 0 ? round((($present + $late) / $marked) * 100, 1) : 0.0;
    };
    $totals = [
        'present' => (int) $classRows->sum(fn ($row) => (int) ($row['attendance']['present'] ?? 0)),
        'late' => (int) $classRows->sum(fn ($row) => (int) ($row['attendance']['late'] ?? 0)),
        'absent' => (int) $classRows->sum(fn ($row) => (int) ($row['attendance']['absent'] ?? 0)),
    ];
    $markedTotal = $totals['present'] + $totals['late'] + $totals['absent'];
    $avgRate = $markedTotal > 0 ? round((($totals['present'] + $totals['late']) / $markedTotal) * 100, 1) : 0.0;
@endphp

<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3">
        <div class="dashboard-card report-kpi h-100">
            <span class="analytics-label">{{ __('messages.student_count') }}</span>
            <span class="analytics-value">{{ $report['students'] }}</span>
            <span class="analytics-meta">{{ __('messages.active_students') }}</span>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="dashboard-card report-kpi h-100">
            <span class="analytics-label">{{ __('messages.classes') }}</span>
            <span class="analytics-value">{{ $classRows->count() }}</span>
            <span class="analytics-meta">{{ __('messages.report_classes_taking_subject') }}</span>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="dashboard-card report-kpi h-100">
            <span class="analytics-label">{{ __('messages.teachers') }}</span>
            <span class="analytics-value">{{ $report['teachers']->count() }}</span>
            <span class="analytics-meta">{{ __('messages.teachers_on_staff') }}</span>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="dashboard-card report-kpi h-100">
            <span class="analytics-label">{{ __('messages.report_class_attendance') }}</span>
            <span class="analytics-value">{{ $avgRate }}%</span>
            <div class="progress att-rate-progress" style="height: 8px;" role="progressbar" aria-valuenow="{{ $avgRate }}" aria-valuemin="0" aria-valuemax="100">
                <div class="progress-bar" style="width: {{ min(100, $avgRate) }}%"></div>
            </div>
            <span class="analytics-meta">{{ __('messages.rate_of_marks') }}</span>
        </div>
    </div>
</div>

<div class="alert alert-light border small mb-3">{{ __('messages.report_subject_attendance_note') }}</div>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="dashboard-card h-100">
            <div class="dashboard-card-head"><h2>{{ __('messages.report_profile') }}</h2></div>
            <dl class="row mb-0">
                <dt class="col-5">{{ __('messages.subject_name') }}</dt>
                <dd class="col-7 text-end">{{ $subject->name }}</dd>
                <dt class="col-5">{{ __('messages.subject_code') }}</dt>
                <dd class="col-7 text-end">{{ $subject->code ?: '-' }}</dd>
                <dt class="col-5">{{ __('messages.classes') }}</dt>
                <dd class="col-7 text-end">{{ $classRows->count() }}</dd>
                <dt class="col-5">{{ __('messages.teachers') }}</dt>
                <dd class="col-7 text-end">{{ $report['teachers']->count() }}</dd>
                <dt class="col-5">{{ __('messages.student_count') }}</dt>
                <dd class="col-7 text-end">{{ $report['students'] }}</dd>
                @if($report['unassigned_classes'] > 0)
                    <dt class="col-5">{{ __('messages.report_unassigned') }}</dt>
                    <dd class="col-7 text-end"><span class="badge bg-warning text-dark">{{ $report['unassigned_classes'] }}</span></dd>
                @endif
            </dl>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="dashboard-card h-100">
            <div class="dashboard-card-head"><h2>{{ __('messages.report_classes_taking_subject') }}</h2></div>

            @if($classRows->isEmpty())
                <p class="text-muted mb-0">{{ __('messages.report_no_classes_for_subject') }}</p>
            @else
                <div class="table-responsive">
                    <table class="table align-middle data-table report-table mb-0">
                        <thead><tr><th>{{ __('messages.class') }}</th><th class="d-none d-md-table-cell d-print-table-cell">{{ __('messages.class_teacher') }}</th><th class="d-none d-md-table-cell d-print-table-cell">{{ __('messages.subject_teacher') }}</th><th class="d-none d-md-table-cell d-print-table-cell">{{ __('messages.student_count') }}</th><th>{{ __('messages.percentage_present') }}</th><th class="text-end d-none d-md-table-cell d-print-table-cell">{{ __('messages.actions') }}</th></tr></thead>
                        <tbody>
                        @foreach($classRows as $row)
                            <tr>
                                <td data-label="{{ __('messages.class') }}"><a href="{{ route('reports.classes', array_merge(['class_id' => $row['class']->id], $period->query())) }}">{{ $row['class']->name }}</a></td>
                                <td class="d-none d-md-table-cell d-print-table-cell" data-label="{{ __('messages.class_teacher') }}">{{ $row['class']->classTeacher?->user?->name ?? '-' }}</td>
                                <td class="d-none d-md-table-cell d-print-table-cell" data-label="{{ __('messages.subject_teacher') }}">
                                    @if($row['subject_teacher'])
                                        <a href="{{ route('reports.teachers', array_merge(['teacher_id' => $row['subject_teacher']->id], $period->query())) }}">{{ $row['subject_teacher']->user?->name }}</a>
                                    @else
                                        <span class="badge bg-warning text-dark">{{ __('messages.report_unassigned') }}</span>
                                    @endif
                                </td>
                                <td class="d-none d-md-table-cell d-print-table-cell" data-label="{{ __('messages.student_count') }}">{{ $row['class']->students_count }}</td>
                                <td data-label="{{ __('messages.percentage_present') }}">
                                    @php($cellRate = $rowRate($row))
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="progress flex-grow-1 att-rate-progress" style="height: 8px; min-width: 70px;" role="progressbar" aria-valuenow="{{ $cellRate }}" aria-valuemin="0" aria-valuemax="100">
                                            <div class="progress-bar" style="width: {{ min(100, $cellRate) }}%"></div>
                                        </div>
                                        <span>{{ $cellRate }}%</span>
                                    </div>
                                </td>
                                <td class="d-none d-md-table-cell d-print-table-cell text-end" data-label="{{ __('messages.actions') }}">
                                    <a class="btn btn-sm btn-outline-primary" href="{{ route('reports.classes', array_merge(['class_id' => $row['class']->id], $period->query())) }}">{{ __('messages.open_report') }}</a>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>
