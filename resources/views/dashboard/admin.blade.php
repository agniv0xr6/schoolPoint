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
@endphp

<div class="row g-3 mb-3">
    @foreach($statCards as $stat)
        <div class="col-6 col-xl-3">
            <a class="dashboard-card stat-card h-100" href="{{ route($stat['route']) }}">
                <span class="stat-label"><i class="bi {{ $stat['icon'] }}"></i>{{ __($stat['label']) }}</span>
                <span class="stat-figure">{{ $stat['value'] }}</span>
            </a>
        </div>
    @endforeach
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-8">
        <div class="dashboard-card h-100">
            <div class="dashboard-card-head">
                <h2>{{ __('messages.today_attendance') }}</h2>
                @if($isSchoolDay && $stats['classes'] > 0)
                    <a class="btn btn-sm btn-primary" href="{{ route('attendance.take', ['date' => $today]) }}">
                        <i class="bi bi-check2-square me-1"></i>{{ __('messages.take_attendance') }}
                    </a>
                @endif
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
                <p class="dashboard-muted mb-3">{{ __('messages.attendance_not_taken') }}</p>
                <a class="btn btn-primary" href="{{ route('attendance.take', ['date' => $today]) }}">
                    <i class="bi bi-check2-square me-1"></i>{{ __('messages.take_attendance') }}
                </a>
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
        <span class="badge {{ $allSet ? 'bg-success' : 'bg-warning text-dark' }}">
            {{ $allSet ? __('messages.all_set') : __('messages.to_do') }}
        </span>
    </div>
    <p class="small text-muted mb-3">{{ __('messages.setup_help') }}</p>
    <ul class="setup-checklist">
        @foreach($checklist as $item)
            <li class="{{ $item['done'] ? 'is-done' : '' }}">
                <i class="bi {{ $item['done'] ? 'bi-check-circle-fill' : 'bi-dash-circle' }}"></i>
                <span>{{ __($item['label']) }}</span>
                @unless($item['done'])
                    <a class="setup-checklist-action" href="{{ route($item['route']) }}">{{ __('messages.set_up') }}</a>
                @endunless
            </li>
        @endforeach
    </ul>
</div>
