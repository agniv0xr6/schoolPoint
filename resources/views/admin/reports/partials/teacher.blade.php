@php
    $assignmentRows = collect();
    foreach ($report['class_teacher_classes'] as $class) {
        $assignmentRows->push(['class' => $class->name, 'role' => __('messages.class_teacher'), 'subject' => '-']);
    }
    foreach ($report['subject_assignments'] as $assignment) {
        $assignmentRows->push([
            'class' => $assignment->schoolClass?->name ?? '-',
            'role' => __('messages.subject_teacher'),
            'subject' => $assignment->subject?->name ?? '-',
        ]);
    }

    $attendance = $report['attendance'];
    $total = (int) $attendance['total'];
    $share = static fn (int $count): float => $total > 0 ? round(($count / $total) * 100, 1) : 0.0;
@endphp

<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3">
        <div class="dashboard-card report-kpi h-100">
            <span class="analytics-label">{{ __('messages.report_records_marked') }}</span>
            <span class="analytics-value">{{ $total }}</span>
            <span class="analytics-meta">{{ trans_choice('messages.days_marked_choice', (int) $attendance['days'], ['count' => (int) $attendance['days']]) }}</span>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="dashboard-card report-kpi h-100">
            <span class="analytics-label">{{ __('messages.report_classes_marked') }}</span>
            <span class="analytics-value">{{ $attendance['classes'] }}</span>
            <span class="analytics-meta">{{ trans_choice('messages.assignments_choice', $assignmentRows->count(), ['count' => $assignmentRows->count()]) }}</span>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="dashboard-card report-kpi h-100">
            <span class="analytics-label">{{ __('messages.present') }}</span>
            <span class="analytics-value">{{ $attendance['present'] }}</span>
            <span class="analytics-meta">{{ $share((int) $attendance['present']) }}% {{ __('messages.of_marks') }}</span>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="dashboard-card report-kpi h-100">
            <span class="analytics-label">{{ __('messages.absent') }}</span>
            <span class="analytics-value">{{ $attendance['absent'] }}</span>
            <span class="analytics-meta">{{ $share((int) $attendance['absent']) }}% {{ __('messages.of_marks') }}</span>
        </div>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-4">
        <div class="dashboard-card h-100 d-flex flex-column">
            <div class="dashboard-card-head"><h2>{{ __('messages.report_profile') }}</h2></div>
            <div class="flex-grow-1 d-flex align-items-center">
                <dl class="row mb-0 w-100">
                    <dt class="col-5">{{ __('messages.teacher_name') }}</dt>
                    <dd class="col-7 text-end">{{ $teacher->user?->name }}</dd>
                    <dt class="col-5">{{ __('messages.teacher_username') }}</dt>
                    <dd class="col-7 text-end">{{ $teacher->user?->username }}</dd>
                    <dt class="col-5">{{ __('messages.status') }}</dt>
                    <dd class="col-7 text-end">
                        <span class="badge {{ $teacher->status === 'active' ? 'bg-success' : 'bg-secondary' }}">
                            {{ $teacher->status === 'active' ? __('messages.active') : __('messages.inactive') }}
                        </span>
                    </dd>
                    <dt class="col-5">{{ __('messages.report_assignments') }}</dt>
                    <dd class="col-7 text-end">{{ $assignmentRows->count() }}</dd>
                </dl>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="dashboard-card h-100">
            <div class="dashboard-card-head"><h2>{{ __('messages.report_assignments') }}</h2></div>

            @if($assignmentRows->isEmpty())
                <p class="text-muted mb-0">{{ __('messages.report_no_assignments') }}</p>
            @else
                <div class="table-responsive">
                    <table class="table align-middle data-table report-table mb-0">
                        <thead><tr><th>{{ __('messages.class') }}</th><th>{{ __('messages.report_role') }}</th><th>{{ __('messages.subject') }}</th></tr></thead>
                        <tbody>
                        @foreach($assignmentRows as $row)
                            <tr>
                                <td data-label="{{ __('messages.class') }}">{{ $row['class'] }}</td>
                                <td data-label="{{ __('messages.report_role') }}">{{ $row['role'] }}</td>
                                <td data-label="{{ __('messages.subject') }}">{{ $row['subject'] }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>

<div class="dashboard-card">
    <div class="dashboard-card-head">
        <h2>{{ __('messages.report_attendance_records') }}</h2>
        <span class="small text-muted">{{ $period->display() }}</span>
    </div>

    <div class="row g-3 align-items-center">
        <div class="col-md-4">
            <div class="analytics-value mb-0">{{ $total }}</div>
            <div class="analytics-meta">{{ __('messages.report_records_marked') }}</div>
        </div>
        <div class="col-md-8">
            @include('admin.reports.partials.attendance-bar', ['attendance' => $attendance])
        </div>
    </div>

    <p class="analytics-meta mt-3 mb-0">
        {{ __('messages.recorded_marks', ['count' => $total]) }}
        &middot; {{ $period->display() }}
    </p>
</div>
