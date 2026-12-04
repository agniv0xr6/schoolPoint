@php
    $statCards = [
        ['label' => 'messages.students', 'value' => $stats['students'], 'icon' => 'bi-people', 'route' => 'students.index'],
        ['label' => 'messages.teachers', 'value' => $stats['teachers'], 'icon' => 'bi-person-video2', 'route' => 'teachers.index'],
        ['label' => 'messages.classes', 'value' => $stats['classes'], 'icon' => 'bi-buildings', 'route' => 'classes.index'],
        ['label' => 'messages.subjects', 'value' => $stats['subjects'], 'icon' => 'bi-journal-bookmark', 'route' => 'subjects.index'],
    ];

    $segments = [
        'present' => ['count' => (int) ($todayCounts['present'] ?? 0), 'label' => __('messages.present')],
        'absent' => ['count' => (int) ($todayCounts['absent'] ?? 0), 'label' => __('messages.absent')],
        'late' => ['count' => (int) ($todayCounts['late'] ?? 0), 'label' => __('messages.late')],
        'pending' => ['count' => $notMarked, 'label' => __('messages.not_marked')],
    ];
    $stripTotal = max(1, $marked + $notMarked);

    $currencies = array_values(array_unique(array_merge(
        array_keys($fees['billed']),
        array_keys($fees['collected']),
        array_keys($fees['outstanding'])
    )));
    sort($currencies);

    $statusLabels = ['unpaid' => 'fee_unpaid', 'partial' => 'fee_partial', 'paid' => 'fee_paid_status'];
    $statusClasses = ['unpaid' => 'bg-secondary', 'partial' => 'bg-warning text-dark', 'paid' => 'bg-success'];

    $nextStep = collect($checklist)->first(fn ($item) => ! $item['done']);
@endphp

<div class="quick-actions">
    <a class="quick-action" href="{{ route('attendance.take', ['date' => $today]) }}">
        <span class="quick-action-icon"><i class="bi bi-calendar2-check" aria-hidden="true"></i></span>
        <span class="quick-action-copy">
            <span class="quick-action-title">{{ __('messages.quick_attendance') }}</span>
            <span class="quick-action-help">{{ __('messages.quick_attendance_help') }}</span>
        </span>
        <i class="bi bi-chevron-right quick-action-arrow" aria-hidden="true"></i>
    </a>
    <a class="quick-action" href="{{ route('fees.index', ['status' => 'unpaid']) }}">
        <span class="quick-action-icon"><i class="bi bi-cash-stack" aria-hidden="true"></i></span>
        <span class="quick-action-copy">
            <span class="quick-action-title">{{ __('messages.quick_payment') }}</span>
            <span class="quick-action-help">{{ __('messages.quick_payment_help') }}</span>
        </span>
        <i class="bi bi-chevron-right quick-action-arrow" aria-hidden="true"></i>
    </a>
    <a class="quick-action" href="{{ route('students.create') }}">
        <span class="quick-action-icon"><i class="bi bi-person-plus" aria-hidden="true"></i></span>
        <span class="quick-action-copy">
            <span class="quick-action-title">{{ __('messages.quick_student') }}</span>
            <span class="quick-action-help">{{ __('messages.quick_student_help') }}</span>
        </span>
        <i class="bi bi-chevron-right quick-action-arrow" aria-hidden="true"></i>
    </a>
</div>

<div class="row g-3 mb-3">
    @foreach($statCards as $stat)
        <div class="col-6 col-xl-3">
            <a class="dashboard-card stat-card h-100" href="{{ route($stat['route']) }}">
                <span class="stat-icon"><i class="bi {{ $stat['icon'] }}" aria-hidden="true"></i></span>
                <span class="stat-copy">
                    <span class="stat-label">{{ __($stat['label']) }}</span>
                    <span class="stat-figure">{{ $stat['value'] }}</span>
                </span>
            </a>
        </div>
    @endforeach
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-8">
        <div class="dashboard-card h-100">
            <div class="dashboard-card-head">
                <h2>{{ __('messages.today_attendance') }}</h2>
            </div>

            @if(!$isSchoolDay)
                <p class="dashboard-muted mb-0"><i class="bi bi-calendar2 me-1"></i>{{ __('messages.no_school_today') }}</p>
            @elseif($activeStudents === 0)
                <div class="empty-state py-3">
                    <div class="empty-state-icon"><i class="bi bi-people"></i></div>
                    <p class="text-muted mb-2">{{ __('messages.no_students') }}</p>
                    <a class="btn btn-primary btn-sm" href="{{ route('students.create') }}">
                        <i class="bi bi-plus-lg me-1"></i>{{ __('messages.add_student') }}
                    </a>
                </div>
            @elseif($marked === 0)
                <div class="empty-state py-3">
                    <div class="empty-state-icon"><i class="bi bi-calendar2-check" aria-hidden="true"></i></div>
                    <p class="text-muted mb-0">{{ __('messages.attendance_not_taken') }}</p>
                </div>
            @else
                <div class="attendance-strip" role="img"
                     aria-label="{{ __('messages.present') }}: {{ $segments['present']['count'] }}, {{ __('messages.absent') }}: {{ $segments['absent']['count'] }}, {{ __('messages.late') }}: {{ $segments['late']['count'] }}, {{ __('messages.not_marked') }}: {{ $segments['pending']['count'] }}">
                    @foreach($segments as $key => $segment)
                        <span class="attendance-strip-seg {{ $key }}" style="width: {{ round($segment['count'] / $stripTotal * 100, 2) }}%"></span>
                    @endforeach
                </div>
                <div class="strip-legend mt-3">
                    @foreach($segments as $key => $segment)
                        <div class="strip-legend-item">
                            <i class="strip-dot {{ $key }}"></i>
                            <span class="strip-legend-label">{{ $segment['label'] }}</span>
                            <span class="strip-legend-figure">{{ $segment['count'] }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <div class="col-lg-4">
        <div class="dashboard-card h-100">
            <div class="dashboard-card-head">
                <h2>{{ __('messages.fee_snapshot') }}</h2>
                <a class="small" href="{{ route('fees.index') }}">{{ __('messages.view') }}</a>
            </div>

            @if($fees['total_fees'] === 0)
                <div class="empty-state py-3">
                    <div class="empty-state-icon"><i class="bi bi-cash-stack"></i></div>
                    <p class="text-muted mb-2">{{ __('messages.no_fees') }}</p>
                    <a class="btn btn-primary btn-sm" href="{{ route('fees.bill') }}">
                        <i class="bi bi-receipt me-1"></i>{{ __('messages.bill_class') }}
                    </a>
                </div>
            @else
                <dl class="fee-rows mb-0">
                    @foreach($currencies as $currency)
                        <div>
                            <dt>{{ __('messages.billed') }}</dt>
                            <dd>{{ number_format((float) ($fees['billed'][$currency] ?? 0), 2) }} {{ $currency }}</dd>
                        </div>
                        <div>
                            <dt>{{ __('messages.collected') }}</dt>
                            <dd class="text-success">{{ number_format((float) ($fees['collected'][$currency] ?? 0), 2) }} {{ $currency }}</dd>
                        </div>
                        <div>
                            <dt>{{ __('messages.outstanding') }}</dt>
                            <dd class="text-danger">{{ number_format((float) ($fees['outstanding'][$currency] ?? 0), 2) }} {{ $currency }}</dd>
                        </div>
                    @endforeach
                </dl>

                @foreach($currencies as $currency)
                    <div class="mt-3">
                        <div class="d-flex justify-content-between small mb-1">
                            <span class="text-muted">{{ $currency }}</span>
                            <span class="fw-semibold">{{ $fees['rates'][$currency] ?? 0 }}% {{ __('messages.fee_collection_rate') }}</span>
                        </div>
                        <div class="fee-rate-bar"><span style="width: {{ min(100, (float) ($fees['rates'][$currency] ?? 0)) }}%"></span></div>
                    </div>
                @endforeach

                <div class="d-flex flex-wrap gap-1 mt-3">
                    @foreach($statusLabels as $status => $key)
                        @if(($fees['status_counts'][$status] ?? 0) > 0)
                            <span class="badge {{ $statusClasses[$status] }}">{{ $fees['status_counts'][$status] }} {{ __('messages.'.$key) }}</span>
                        @endif
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>

<div class="dashboard-card">
    <div class="dashboard-card-head">
        <h2>{{ __('messages.setup') }}</h2>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <span class="badge {{ $allSet ? 'bg-success' : 'bg-secondary' }}">
                {{ $allSet ? __('messages.all_set') : __('messages.to_do') }}
            </span>
            @if($nextStep)
                <a class="btn btn-primary btn-sm" href="{{ route($nextStep['route']) }}">
                    {{ __('messages.next_step') }} <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
                </a>
            @endif
        </div>
    </div>
    <p class="small text-muted mb-3">{{ __('messages.setup_help') }}</p>
    <ul class="setup-checklist">
        @foreach($checklist as $item)
            <li class="{{ $item['done'] ? 'is-done' : '' }}{{ $nextStep && $nextStep['route'] === $item['route'] ? ' is-next' : '' }}">
                <i class="bi {{ $item['done'] ? 'bi-check-circle-fill' : 'bi-circle' }}" aria-hidden="true"></i>
                <span>{{ __($item['label']) }}</span>
                @if($nextStep && $nextStep['route'] === $item['route'])
                    <span class="badge bg-primary ms-2">{{ __('messages.setup_help_step') }}</span>
                @endif
            </li>
        @endforeach
    </ul>
</div>
