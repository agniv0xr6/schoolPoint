@php
    $currencies = array_values(array_unique(array_merge(
        array_keys($report['fees_billed']),
        array_keys($report['fees_paid']),
        array_keys($report['balance'])
    )));
    sort($currencies);
    $primary = $currencies[0] ?? null;
    $attendance = $report['attendance'];
    $marked = (int) $attendance['present'] + (int) $attendance['late'] + (int) $attendance['absent'];
    $rate = $marked > 0 ? round((((int) $attendance['present'] + (int) $attendance['late']) / $marked) * 100, 1) : 0.0;
@endphp

<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3">
        <div class="dashboard-card report-kpi h-100">
            <span class="analytics-label">{{ __('messages.report_attendance') }}</span>
            <span class="analytics-value">{{ $rate }}%</span>
            <div class="progress att-rate-progress" style="height: 8px;" role="progressbar" aria-valuenow="{{ $rate }}" aria-valuemin="0" aria-valuemax="100">
                <div class="progress-bar" style="width: {{ min(100, $rate) }}%"></div>
            </div>
            <span class="analytics-meta">{{ __('messages.recorded_marks', ['count' => $marked]) }}</span>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="dashboard-card report-kpi h-100">
            <span class="analytics-label">{{ __('messages.report_fees_billed') }}</span>
            <span class="analytics-value">{{ $primary ? \App\Support\Money::format($report['fees_billed'][$primary] ?? '0.00', $primary) : '—' }}</span>
            <span class="analytics-meta">{{ $period->display() }}</span>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="dashboard-card report-kpi h-100">
            <span class="analytics-label">{{ __('messages.report_payments_in_range') }}</span>
            <span class="analytics-value">{{ $primary ? \App\Support\Money::format($report['fees_paid'][$primary] ?? '0.00', $primary) : '—' }}</span>
            <span class="analytics-meta">{{ $period->display() }}</span>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="dashboard-card report-kpi h-100">
            <span class="analytics-label">{{ __('messages.report_balance_now') }}</span>
            <span class="analytics-value">{{ $primary ? \App\Support\Money::format($report['balance'][$primary] ?? '0.00', $primary) : '—' }}</span>
            <span class="analytics-meta">{{ __('messages.balance_across_open') }}</span>
        </div>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-4">
        <div class="dashboard-card h-100">
            <div class="dashboard-card-head"><h2>{{ __('messages.report_profile') }}</h2></div>
            <dl class="row mb-0">
                <dt class="col-5">{{ __('messages.student_name') }}</dt>
                <dd class="col-7 text-end">{{ $student->name }}</dd>
                <dt class="col-5">{{ __('messages.student_id') }}</dt>
                <dd class="col-7 text-end"><code>{{ $student->student_id }}</code></dd>
                <dt class="col-5">{{ __('messages.class') }}</dt>
                <dd class="col-7 text-end">{{ $student->schoolClass?->name ?? '-' }}</dd>
                <dt class="col-5">{{ __('messages.status') }}</dt>
                <dd class="col-7 text-end">
                    <span class="badge {{ $student->status === 'active' ? 'bg-success' : ($student->status === 'graduated' ? 'bg-primary' : 'bg-secondary') }}">
                        {{ __('messages.'.$student->status) }}
                    </span>
                </dd>
                <dt class="col-5">{{ __('messages.guardian_phone') }}</dt>
                <dd class="col-7 text-end">{{ $student->guardian_phone }}</dd>
            </dl>
        </div>
    </div>

    <div class="col-lg-8 d-none d-md-block d-print-block">
        <div class="dashboard-card h-100 d-flex flex-column">
            <div class="dashboard-card-head"><h2>{{ __('messages.report_fees') }}</h2></div>

            <div class="flex-grow-1 d-flex align-items-center">
                @if($currencies === [])
                    <p class="text-muted mb-0">{{ __('messages.report_no_fees_in_range') }}</p>
                @else
                    <div class="table-responsive w-100 d-none d-md-block d-print-block">
                        <table class="table align-middle data-table report-table mb-0">
                            <thead>
                            <tr>
                                <th>{{ __('messages.currency') }}</th>
                                <th>{{ __('messages.report_fees_billed') }}</th>
                                <th>{{ __('messages.report_payments_in_range') }}</th>
                                <th>{{ __('messages.report_balance_now') }}</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($currencies as $currency)
                                <tr>
                                    <td data-label="{{ __('messages.currency') }}">{{ $currency }}</td>
                                    <td data-label="{{ __('messages.report_fees_billed') }}">{{ \App\Support\Money::format($report['fees_billed'][$currency] ?? '0.00') }}</td>
                                    <td data-label="{{ __('messages.report_payments_in_range') }}">{{ \App\Support\Money::format($report['fees_paid'][$currency] ?? '0.00') }}</td>
                                    <td data-label="{{ __('messages.report_balance_now') }}" class="fw-semibold">{{ \App\Support\Money::format($report['balance'][$currency] ?? '0.00') }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

<div class="dashboard-card">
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
