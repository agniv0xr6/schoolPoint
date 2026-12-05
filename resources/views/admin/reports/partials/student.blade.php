@php
    $attendance = $report['attendance'];
    $marked = (int) $attendance['present'] + (int) $attendance['late'] + (int) $attendance['absent'];
    $rate = $marked > 0 ? round((((int) $attendance['present'] + (int) $attendance['late']) / $marked) * 100, 1) : 0.0;
    $currencies = array_values(array_unique(array_merge(
        array_keys($report['fees_billed']),
        array_keys($report['fees_paid']),
        array_keys($report['balance'])
    )));
    sort($currencies);
    $primary = \App\Support\Money::primary($report['fees_billed'], $report['fees_paid'], $report['balance']);
    $fees = $report['fees'];
    $feeTotals = [];
    foreach ($fees as $fee) {
        $currency = $fee['currency'];
        $feeTotals[$currency] ??= ['billed' => '0.00', 'paid' => '0.00', 'balance' => '0.00'];
        $feeTotals[$currency]['billed'] = bcadd($feeTotals[$currency]['billed'], $fee['billed'], 2);
        $feeTotals[$currency]['paid'] = bcadd($feeTotals[$currency]['paid'], $fee['paid'], 2);
        $feeTotals[$currency]['balance'] = bcadd($feeTotals[$currency]['balance'], $fee['balance'], 2);
    }
    $kpiBilled = $primary ? ($feeTotals[$primary]['billed'] ?? '0.00') : null;
    $kpiPaid = $primary ? ($feeTotals[$primary]['paid'] ?? '0.00') : null;
    $kpiBalance = $primary ? ($feeTotals[$primary]['balance'] ?? '0.00') : null;
    $initials = collect(preg_split('/\s+/', trim($student->name)))->filter()->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->take(2)->implode('');
    $statusClasses = ['unpaid' => 'bg-secondary', 'partial' => 'bg-warning text-dark', 'paid' => 'bg-success', 'void' => 'bg-dark'];
    $statusLabels = ['unpaid' => 'fee_unpaid', 'partial' => 'fee_partial', 'paid' => 'fee_paid_status', 'void' => 'fee_void'];
@endphp

<x-report-identity
    :title="$student->name"
    :subtitle="$student->schoolClass?->name ?? '-'"
    :avatar="$student->photo_path ? route('photos.students.show', $student) : null"
    :initials="$initials"
    :status="__('messages.'.$student->status)"
    status-tone="{{ $student->status === 'active' ? 'bg-success' : 'bg-secondary' }}"
    :meta="[
        ['label' => __('messages.student_id'), 'value' => $student->student_id],
        ['label' => __('messages.guardian_phone'), 'value' => $student->guardian_phone],
    ]"
/>

<div class="report-kpi-grid">
    <x-report-kpi :label="__('messages.report_attendance')" :value="$rate.'%'" :meta="__('messages.rate_of_marks')" icon="bi-graph-up" tone="green" :progress="$rate" />
    <x-report-kpi :label="__('messages.report_fees_billed')" :value="$kpiBilled !== null ? \App\Support\Money::format($kpiBilled, $primary) : '—'" :meta="__('messages.total')" icon="bi-receipt" tone="blue" />
    <x-report-kpi :label="__('messages.report_payments_in_range')" :value="$kpiPaid !== null ? \App\Support\Money::format($kpiPaid, $primary) : '—'" :meta="__('messages.received')" icon="bi-cash-coin" tone="green" />
    <x-report-kpi :label="__('messages.report_balance_now')" :value="$kpiBalance !== null ? \App\Support\Money::format($kpiBalance, $primary) : '—'" icon="bi-wallet2" :tone="$kpiBalance !== null && bccomp($kpiBalance, '0.00', 2) > 0 ? 'red' : 'green'" />
</div>

<x-report-attendance :attendance="$attendance" :monthly="$report['monthly']" />

<section class="report-section">
    <div class="report-section-head">
        <div>
            <h2>{{ __('messages.report_fees') }}</h2>
        </div>
        @if(count($currencies) === 1)
            <span class="badge bg-light text-dark border">{{ $primary }}</span>
        @endif
    </div>

    @if($fees->isEmpty())
        <p class="report-empty-note">{{ __('messages.report_no_fees_in_range') }}</p>
    @else
        <div class="table-responsive">
            <table class="table report-table report-fees-table mb-0">
                <thead>
                <tr>
                    <th>{{ __('messages.fee_title') }}</th>
                    @if(count($currencies) > 1)
                        <th>{{ __('messages.currency') }}</th>
                    @endif
                    <th class="text-end">{{ __('messages.billed') }}</th>
                    <th class="text-end">{{ __('messages.paid') }}</th>
                    <th class="text-end">{{ __('messages.balance') }}</th>
                    <th>{{ __('messages.status') }}</th>
                </tr>
                </thead>
                <tbody>
                @foreach($fees as $fee)
                    <tr>
                        <td>{{ $fee['title'] }}</td>
                        @if(count($currencies) > 1)
                            <td>{{ $fee['currency'] }}</td>
                        @endif
                        <td class="text-end">{{ \App\Support\Money::format($fee['billed']) }}</td>
                        <td class="text-end">{{ \App\Support\Money::format($fee['paid']) }}</td>
                        <td class="text-end">{{ \App\Support\Money::format($fee['balance']) }}</td>
                        <td>
                            <span class="badge {{ $statusClasses[$fee['status']] ?? 'bg-secondary' }}">
                                {{ __('messages.'.($statusLabels[$fee['status']] ?? 'fee_unpaid')) }}
                            </span>
                        </td>
                    </tr>
                @endforeach
                </tbody>
                <tfoot>
                @foreach($currencies as $currency)
                    @php
                        $billed = $feeTotals[$currency]['billed'] ?? '0.00';
                        $paid = $feeTotals[$currency]['paid'] ?? '0.00';
                        $balance = $feeTotals[$currency]['balance'] ?? '0.00';
                    @endphp
                    <tr>
                        <td><strong>{{ __('messages.total') }}</strong></td>
                        @if(count($currencies) > 1)
                            <td><strong>{{ $currency }}</strong></td>
                        @endif
                        <td class="text-end"><strong>{{ \App\Support\Money::format($billed) }}</strong></td>
                        <td class="text-end"><strong>{{ \App\Support\Money::format($paid) }}</strong></td>
                        <td class="text-end"><strong>{{ \App\Support\Money::format($balance) }}</strong></td>
                        <td></td>
                    </tr>
                @endforeach
                </tfoot>
            </table>
        </div>
    @endif
</section>
