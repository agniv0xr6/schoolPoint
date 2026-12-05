@php
    $currencies = array_values(array_unique(array_merge(
        array_keys($report['fees_billed']),
        array_keys($report['fees_collected']),
        array_keys($report['outstanding'])
    )));
    sort($currencies);
    $primary = \App\Support\Money::primary($report['fees_billed'], $report['fees_collected'], $report['outstanding']);
    $attendance = $report['attendance'];
    $rate = (float) ($attendance['percentage'] ?? 0);
@endphp

<div class="report-kpi-grid">
    <x-report-kpi :label="__('messages.report_attendance')" :value="$rate.'%'" :meta="__('messages.rate_of_marks')" icon="bi-graph-up" tone="green" :progress="$rate" />
    <x-report-kpi :label="__('messages.report_fees_billed')" :value="$primary ? \App\Support\Money::format($report['fees_billed'][$primary] ?? '0.00', $primary) : '—'" :meta="__('messages.total')" icon="bi-receipt" tone="blue" />
    <x-report-kpi :label="__('messages.report_payments_in_range')" :value="$primary ? \App\Support\Money::format($report['fees_collected'][$primary] ?? '0.00', $primary) : '—'" :meta="__('messages.received')" icon="bi-cash-coin" tone="green" />
    <x-report-kpi :label="__('messages.report_balance_now')" :value="$primary ? \App\Support\Money::format($report['outstanding'][$primary] ?? '0.00', $primary) : '—'" icon="bi-wallet2" :tone="$primary && bccomp((string) ($report['outstanding'][$primary] ?? '0.00'), '0.00', 2) > 0 ? 'red' : 'green'" />
</div>

<x-report-attendance :attendance="$attendance" :monthly="$report['monthly']" />

<section class="report-section">
    <div class="report-section-head">
        <div>
            <h2>{{ __('messages.report_class_attendance') }}</h2>
        </div>
    </div>

    @if($report['class_rows']->isEmpty())
        <p class="report-empty-note">{{ __('messages.report_no_classes') }}</p>
    @else
        <div class="table-responsive">
            <table class="table report-table mb-0">
                <thead>
                <tr>
                    <th>{{ __('messages.class') }}</th>
                    <th>{{ __('messages.class_teacher') }}</th>
                    <th>{{ __('messages.student_count') }}</th>
                    <th>{{ __('messages.percentage_present') }}</th>
                </tr>
                </thead>
                <tbody>
                @foreach($report['class_rows'] as $row)
                    <tr>
                        <td><a href="{{ route('reports.classes', array_merge(['class_id' => $row['class']->id], $period->query())) }}">{{ $row['class']->name }}</a></td>
                        <td>{{ $row['class']->classTeacher?->user?->name ?? '-' }}</td>
                        <td>{{ $row['students'] }}</td>
                        <td>
                            <div class="report-rate-cell">
                                <div class="report-rate-track"><span style="width: {{ min(100, (float) $row['percentage']) }}%"></span></div>
                                <span>{{ $row['percentage'] }}%</span>
                            </div>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
