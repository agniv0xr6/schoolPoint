@props([
    'attendance',
    'monthly' => [],
    'recorded' => null,
    'schoolDays' => null,
])

@php
    $present = (int) ($attendance['present'] ?? 0);
    $late = (int) ($attendance['late'] ?? 0);
    $absent = (int) ($attendance['absent'] ?? 0);
    $recordedDays = $recorded ?? ($attendance['recorded_days'] ?? ($present + $late + $absent));
    $totalDays = $schoolDays ?? ($attendance['school_days'] ?? 0);
    $hasChartData = collect($monthly)->sum('recorded') > 0;
@endphp

<section class="report-section report-attendance">
    <div class="report-section-head">
        <div>
            <h2>{{ __('messages.report_attendance') }}</h2>
            <p>{{ __('messages.days_recorded_of', ['recorded' => $recordedDays, 'total' => $totalDays]) }}</p>
        </div>
    </div>

    <div class="report-attendance-body">
        <div class="report-chips">
            <span class="report-chip report-chip--present">
                <i class="bi bi-check-lg" aria-hidden="true"></i>{{ __('messages.present') }} <b>{{ $present }}</b>
            </span>
            <span class="report-chip report-chip--late">
                <i class="bi bi-clock" aria-hidden="true"></i>{{ __('messages.late') }} <b>{{ $late }}</b>
            </span>
            <span class="report-chip report-chip--absent">
                <i class="bi bi-x-lg" aria-hidden="true"></i>{{ __('messages.absent') }} <b>{{ $absent }}</b>
            </span>
        </div>

        <div class="report-month-chart" role="img" aria-label="{{ __('messages.attendance_trend') }}">
            @foreach($monthly as $month)
                <div class="report-month-row" title="{{ $month['label'] }}: {{ $month['rate'] }}%">
                    <span class="report-month-label">{{ $month['label'] }}</span>
                    <div class="report-month-track">
                        <span style="width: {{ min(100, (float) $month['rate']) }}%"></span>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    @if(! $hasChartData)
        <p class="report-empty-note">{{ __('messages.report_no_attendance_in_range') }}</p>
    @endif
</section>
