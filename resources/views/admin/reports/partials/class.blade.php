@php
    $attendance = $report['attendance'];
    $marked = (int) $attendance['present'] + (int) $attendance['late'] + (int) $attendance['absent'];
    $rate = $marked > 0 ? round((((int) $attendance['present'] + (int) $attendance['late']) / $marked) * 100, 1) : 0.0;
    $currencies = array_values(array_unique(array_merge(
        array_keys($report['collected']),
        array_keys($report['outstanding'])
    )));
    sort($currencies);
    $primary = \App\Support\Money::primary($report['collected'], $report['outstanding']);
    $owing = $report['owing'];
@endphp

<x-report-identity
    :title="$class->name"
    :subtitle="$class->classTeacher?->user?->name ?? __('messages.unassigned_teacher')"
    icon="bi-buildings"
    :status="__('messages.'.$class->status)"
    status-tone="{{ $class->status === 'active' ? 'bg-success' : 'bg-secondary' }}"
    :meta="[
        ['label' => __('messages.student_count'), 'value' => $class->students_count],
    ]"
/>

<div class="report-kpi-grid">
    <x-report-kpi :label="__('messages.report_attendance')" :value="$rate.'%'" :meta="__('messages.rate_of_marks')" icon="bi-graph-up" tone="green" :progress="$rate" />
    <x-report-kpi :label="__('messages.student_count')" :value="$class->students_count" :meta="__('messages.active_students')" icon="bi-people" tone="blue" />
    <x-report-kpi :label="__('messages.report_payments_in_range')" :value="$primary ? \App\Support\Money::format($report['collected'][$primary] ?? '0.00', $primary) : '—'" :meta="__('messages.received')" icon="bi-cash-coin" tone="green" />
    <x-report-kpi :label="__('messages.report_balance_now')" :value="$primary ? \App\Support\Money::format($report['outstanding'][$primary] ?? '0.00', $primary) : '—'" icon="bi-exclamation-circle" :tone="$primary && bccomp((string) ($report['outstanding'][$primary] ?? '0.00'), '0.00', 2) > 0 ? 'red' : 'green'" />
</div>

<x-report-attendance :attendance="$attendance" :monthly="$report['monthly']" />

<section class="report-section">
    <div class="report-section-head">
        <div>
            <h2>{{ __('messages.report_students_who_owe') }}</h2>
        </div>
        @if(count($currencies) === 1)
            <span class="badge bg-light text-dark border">{{ $primary }}</span>
        @endif
    </div>

    @if($owing->isEmpty())
        <p class="report-empty-note">{{ __('messages.report_no_owing_students') }}</p>
    @else
        <div class="table-responsive">
            <table class="table report-table mb-0">
                <thead>
                <tr>
                    <th>{{ __('messages.student_name') }}</th>
                    <th>{{ __('messages.student_id') }}</th>
                    @if(count($currencies) > 1)
                        <th>{{ __('messages.currency') }}</th>
                    @endif
                    <th class="text-end">{{ __('messages.report_outstanding') }}</th>
                </tr>
                </thead>
                <tbody>
                @foreach($owing as $row)
                    @foreach($row['balances'] as $currency => $balance)
                        <tr>
                            <td><a href="{{ route('students.show', $row['student']) }}">{{ $row['student']->name }}</a></td>
                            <td><code>{{ $row['student']->student_id }}</code></td>
                            @if(count($currencies) > 1)
                                <td>{{ $currency }}</td>
                            @endif
                            <td class="text-end">{{ \App\Support\Money::format($balance) }}</td>
                        </tr>
                    @endforeach
                @endforeach
                </tbody>
                <tfoot>
                @foreach($currencies as $currency)
                    <tr>
                        <td colspan="{{ count($currencies) > 1 ? 2 : 1 }}"><strong>{{ __('messages.total') }}</strong></td>
                        @if(count($currencies) > 1)
                            <td><strong>{{ $currency }}</strong></td>
                        @endif
                        <td class="text-end"><strong>{{ \App\Support\Money::format($report['outstanding'][$currency] ?? '0.00') }}</strong></td>
                    </tr>
                @endforeach
                </tfoot>
            </table>
        </div>
    @endif
</section>
