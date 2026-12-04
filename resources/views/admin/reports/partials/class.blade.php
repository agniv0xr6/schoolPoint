@php
    $currencies = array_values(array_unique(array_merge(
        array_keys($report['collected']),
        array_keys($report['outstanding'])
    )));
    sort($currencies);
    $primary = $currencies[0] ?? null;
    $attendance = $report['attendance'];
    $marked = (int) $attendance['present'] + (int) $attendance['late'] + (int) $attendance['absent'];
    $rate = $marked > 0 ? round((((int) $attendance['present'] + (int) $attendance['late']) / $marked) * 100, 1) : 0.0;
    $owingCount = $report['owing']->count();
@endphp

<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3">
        <x-report-kpi :label="__('messages.report_attendance')" :value="$rate.'%'" :meta="$attendance['school_days'].' '.__('messages.school_days_lc')" icon="bi-graph-up" tone="green" :progress="$rate" />
    </div>
    <div class="col-6 col-lg-3">
        <x-report-kpi :label="__('messages.student_count')" :value="$class->students_count" :meta="__('messages.active_students')" icon="bi-people" tone="blue" />
    </div>
    <div class="col-6 col-lg-3">
        <x-report-kpi :label="__('messages.report_collected')" :value="$primary ? \App\Support\Money::format($report['collected'][$primary] ?? '0.00', $primary) : '—'" :meta="$period->display()" icon="bi-cash-coin" tone="green" />
    </div>
    <div class="col-6 col-lg-3">
        <x-report-kpi :label="__('messages.report_outstanding')" :value="$primary ? \App\Support\Money::format($report['outstanding'][$primary] ?? '0.00', $primary) : '—'" :meta="$owingCount.' '.__('messages.students_who_owe_lc')" icon="bi-exclamation-circle" tone="amber" />
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-4">
        <div class="dashboard-card report-profile h-100 d-flex flex-column">
            <div class="dashboard-card-head"><h2>{{ __('messages.report_profile') }}</h2></div>
            <div class="flex-grow-1">
                <dl class="row mb-0 w-100">
                    <dt class="col-5">{{ __('messages.class') }}</dt>
                    <dd class="col-7 text-end">{{ $class->name }}</dd>
                    <dt class="col-5">{{ __('messages.class_teacher') }}</dt>
                    <dd class="col-7 text-end">{{ $class->classTeacher?->user?->name ?? '-' }}</dd>
                    <dt class="col-5">{{ __('messages.student_count') }}</dt>
                    <dd class="col-7 text-end">{{ $class->students_count }}</dd>
                    <dt class="col-5">{{ __('messages.status') }}</dt>
                    <dd class="col-7 text-end">
                        <span class="badge {{ $class->status === 'active' ? 'bg-success' : 'bg-secondary' }}">
                            {{ $class->status === 'active' ? __('messages.active') : __('messages.archived') }}
                        </span>
                    </dd>
                </dl>
            </div>
        </div>
    </div>

    <div class="col-lg-8 d-none d-md-block d-print-block">
        <div class="dashboard-card h-100">
            <div class="dashboard-card-head"><h2>{{ __('messages.report_fees') }}</h2></div>

            @if($currencies === [])
                <p class="text-muted mb-0">{{ __('messages.report_no_fees_in_range') }}</p>
            @else
                <div class="table-responsive d-none d-md-block d-print-block">
                    <table class="table align-middle data-table report-table mb-0">
                        <thead><tr><th>{{ __('messages.currency') }}</th><th>{{ __('messages.report_collected') }}</th><th>{{ __('messages.report_outstanding') }}</th></tr></thead>
                        <tbody>
                        @foreach($currencies as $currency)
                            <tr>
                                <td data-label="{{ __('messages.currency') }}">{{ $currency }}</td>
                                <td data-label="{{ __('messages.report_collected') }}">{{ \App\Support\Money::format($report['collected'][$currency] ?? '0.00') }}</td>
                                <td data-label="{{ __('messages.report_outstanding') }}" class="fw-semibold">{{ \App\Support\Money::format($report['outstanding'][$currency] ?? '0.00') }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                    <p class="analytics-meta mt-3 mb-0">{{ __('messages.report_fees_note') }}</p>
                </div>
            @endif
        </div>
    </div>
</div>

<div class="dashboard-card mb-3">
    <div class="dashboard-card-head">
        <h2>{{ __('messages.report_attendance') }}</h2>
        <span class="small text-muted">{{ $period->display() }}</span>
    </div>

    <div class="row g-3 align-items-center">
        <div class="col-md-4">
            <div class="analytics-value mb-0">{{ $rate }}%</div>
            <div class="analytics-meta">{{ __('messages.rate_of_marks') }}</div>
        </div>
        <div class="col-md-8">
            @include('admin.reports.partials.attendance-bar', ['attendance' => $attendance])
        </div>
    </div>

    <p class="analytics-meta mt-3 mb-0">
        {{ __('messages.recorded_marks', ['count' => $marked]) }}
        &middot; {{ $attendance['school_days'] }} {{ __('messages.school_days_lc') }}
        &middot; {{ $period->display() }}
    </p>
</div>

<div class="dashboard-card">
    <div class="dashboard-card-head"><h2>{{ __('messages.report_students_who_owe') }}</h2></div>

    @if($report['owing']->isEmpty())
        <p class="text-muted mb-0">{{ __('messages.report_no_owing_students') }}</p>
    @else
        <div class="table-responsive">
            <table class="table align-middle data-table report-table mb-0">
                <thead><tr><th>{{ __('messages.student_name') }}</th><th class="d-none d-md-table-cell d-print-table-cell">{{ __('messages.student_id') }}</th><th>{{ __('messages.report_outstanding') }}</th></tr></thead>
                <tbody>
                @foreach($report['owing'] as $row)
                    <tr>
                        <td data-label="{{ __('messages.student_name') }}"><a href="{{ route('students.show', $row['student']) }}">{{ $row['student']->name }}</a></td>
                        <td class="d-none d-md-table-cell d-print-table-cell" data-label="{{ __('messages.student_id') }}"><code>{{ $row['student']->student_id }}</code></td>
                        <td data-label="{{ __('messages.report_outstanding') }}" class="text-end">
                            @foreach($row['balances'] as $currency => $amount)
                                <div>{{ \App\Support\Money::format($amount, $currency) }}</div>
                            @endforeach
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
