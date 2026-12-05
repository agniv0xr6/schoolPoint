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
    $initials = collect(preg_split('/\s+/', trim($teacher->user?->name ?? '')))->filter()->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->take(2)->implode('');
@endphp

<x-report-identity
    :title="$teacher->user?->name"
    :subtitle="'@'.($teacher->user?->username ?? '-')"
    :avatar="$teacher->photo_path ? route('photos.teachers.show', $teacher) : null"
    :initials="$initials"
    :status="$teacher->status === 'active' ? __('messages.active') : __('messages.inactive')"
    status-tone="{{ $teacher->status === 'active' ? 'bg-success' : 'bg-secondary' }}"
    :meta="[
        ['label' => __('messages.report_assignments'), 'value' => $assignmentRows->count()],
    ]"
/>

<div class="report-kpi-grid">
    <x-report-kpi :label="__('messages.report_attendance')" :value="$attendance['percentage'].'%'" :meta="__('messages.rate_of_marks')" icon="bi-graph-up" tone="green" :progress="$attendance['percentage']" />
    <x-report-kpi :label="__('messages.report_records_marked')" :value="$total" :meta="__('messages.days_recorded_of', ['recorded' => $attendance['recorded_days'] ?? 0, 'total' => $attendance['school_days'] ?? 0])" icon="bi-list-check" tone="blue" />
    <x-report-kpi :label="__('messages.present')" :value="$attendance['present']" :meta="$share((int) $attendance['present']).'% '.__('messages.of_marks')" icon="bi-check2-circle" tone="green" />
    <x-report-kpi :label="__('messages.absent')" :value="$attendance['absent']" :meta="$share((int) $attendance['absent']).'% '.__('messages.of_marks')" icon="bi-x-circle" tone="red" />
</div>

<x-report-attendance :attendance="$attendance" :monthly="$report['monthly']" />

<section class="report-section">
    <div class="report-section-head">
        <div>
            <h2>{{ __('messages.report_assignments') }}</h2>
        </div>
    </div>

    @if($assignmentRows->isEmpty())
        <p class="report-empty-note">{{ __('messages.report_no_assignments') }}</p>
    @else
        <div class="table-responsive">
            <table class="table report-table mb-0">
                <thead>
                <tr>
                    <th>{{ __('messages.class') }}</th>
                    <th>{{ __('messages.report_role') }}</th>
                    <th>{{ __('messages.subject') }}</th>
                </tr>
                </thead>
                <tbody>
                @foreach($assignmentRows as $row)
                    <tr>
                        <td>{{ $row['class'] }}</td>
                        <td>{{ $row['role'] }}</td>
                        <td>{{ $row['subject'] }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
