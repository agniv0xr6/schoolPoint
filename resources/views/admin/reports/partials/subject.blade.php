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

<x-report-identity
    :title="$subject->name"
    :subtitle="$subject->code ?: __('messages.subject')"
    icon="bi-journal-bookmark"
    :meta="[
        ['label' => __('messages.classes'), 'value' => $classRows->count()],
        ['label' => __('messages.teachers'), 'value' => $report['teachers']->count()],
        ['label' => __('messages.student_count'), 'value' => $report['students']],
    ]"
/>

<div class="report-kpi-grid">
    <x-report-kpi :label="__('messages.report_attendance')" :value="$avgRate.'%'" :meta="__('messages.rate_of_marks')" icon="bi-graph-up" tone="green" :progress="$avgRate" />
    <x-report-kpi :label="__('messages.student_count')" :value="$report['students']" :meta="__('messages.active_students')" icon="bi-people" tone="blue" />
    <x-report-kpi :label="__('messages.classes')" :value="$classRows->count()" :meta="__('messages.report_classes_taking_subject')" icon="bi-buildings" tone="blue" />
    <x-report-kpi :label="__('messages.teachers')" :value="$report['teachers']->count()" :meta="__('messages.teachers_on_staff')" icon="bi-person-video2" tone="green" />
</div>

<x-report-attendance
    :attendance="array_merge($totals, ['recorded_days' => $report['recorded_days'], 'school_days' => $report['school_days']])"
    :monthly="$report['monthly']"
/>

<section class="report-section">
    <div class="report-section-head">
        <div>
            <h2>{{ __('messages.report_classes_taking_subject') }}</h2>
        </div>
    </div>

    @if($classRows->isEmpty())
        <p class="report-empty-note">{{ __('messages.report_no_classes_for_subject') }}</p>
    @else
        <div class="table-responsive">
            <table class="table report-table mb-0">
                <thead>
                <tr>
                    <th>{{ __('messages.class') }}</th>
                    <th>{{ __('messages.class_teacher') }}</th>
                    <th>{{ __('messages.subject_teacher') }}</th>
                    <th>{{ __('messages.student_count') }}</th>
                    <th>{{ __('messages.percentage_present') }}</th>
                </tr>
                </thead>
                <tbody>
                @foreach($classRows as $row)
                    @php($cellRate = $rowRate($row))
                    <tr>
                        <td><a href="{{ route('reports.classes', array_merge(['class_id' => $row['class']->id], $period->query())) }}">{{ $row['class']->name }}</a></td>
                        <td>{{ $row['class']->classTeacher?->user?->name ?? '-' }}</td>
                        <td>{{ $row['subject_teacher']?->user?->name ?? __('messages.report_unassigned') }}</td>
                        <td>{{ $row['class']->students_count }}</td>
                        <td>
                            <div class="report-rate-cell">
                                <div class="report-rate-track"><span style="width: {{ min(100, $cellRate) }}%"></span></div>
                                <span>{{ $cellRate }}%</span>
                            </div>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
