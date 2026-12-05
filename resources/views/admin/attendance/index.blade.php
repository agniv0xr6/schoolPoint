@extends('layouts.app')

@section('title', __('messages.attendance'))

@section('content')
    <div class="dashboard-heading">
        <div>
            <h1>{{ __('messages.attendance') }}</h1>
            <p>{{ __('messages.attendance_help') }}</p>
        </div>
        @if($class)
            <div class="d-flex flex-wrap gap-2">
                <a class="btn btn-outline-primary" href="{{ route('attendance.print', ['class_id' => $class->id, 'month' => $month]) }}"><i class="bi bi-printer me-1"></i>{{ __('messages.print_grid') }}</a>
                <a class="btn btn-outline-primary" href="{{ route('attendance.csv', ['class_id' => $class->id, 'month' => $month]) }}"><i class="bi bi-filetype-csv me-1"></i>{{ __('messages.download_csv') }}</a>
                <a class="btn btn-primary" href="{{ route('attendance.take', ['class_id' => $class->id, 'date' => now()->toDateString()]) }}"><i class="bi bi-check2-square me-1"></i>{{ __('messages.take_attendance') }}</a>
            </div>
        @endif
    </div>

    <div class="dashboard-card mb-3">
        <form method="GET" action="{{ route('attendance.index') }}" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label" for="class_id">{{ __('messages.class') }}</label>
                <select class="form-select" id="class_id" name="class_id" onchange="this.form.submit()">
                    @foreach($classes as $option)
                        <option value="{{ $option->id }}" @selected($class?->id === $option->id)>{{ $option->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="month">{{ __('messages.month') }}</label>
                <input class="form-control" id="month" name="month" type="month" value="{{ $month }}" onchange="this.form.submit()">
            </div>
            <div class="col-md-2">
                <button class="btn btn-primary" type="submit">{{ __('messages.search') }}</button>
            </div>
        </form>
    </div>

    @if($class && $summary)
        @php($totalMarks = $summary['present'] + $summary['late'] + $summary['absent'])
        @php($share = fn (int $count) => $totalMarks > 0 ? round(($count / $totalMarks) * 100, 1) : 0)
        @php($classRate = $totalMarks > 0 ? round((($summary['present'] + $summary['late']) / $totalMarks) * 100, 1) : 0.0)
        <div class="row g-3 mb-3">
            <div class="col-6 col-lg-3">
                <x-report-kpi :label="__('messages.present')" :value="$summary['present']" :meta="$share($summary['present']).'% '.__('messages.of_marks')" icon="bi-check2-circle" tone="green" />
            </div>
            <div class="col-6 col-lg-3">
                <x-report-kpi :label="__('messages.late')" :value="$summary['late']" :meta="$share($summary['late']).'% '.__('messages.of_marks')" icon="bi-clock-history" tone="amber" />
            </div>
            <div class="col-6 col-lg-3">
                <x-report-kpi :label="__('messages.absent')" :value="$summary['absent']" :meta="$share($summary['absent']).'% '.__('messages.of_marks')" icon="bi-x-circle" tone="red" />
            </div>
            <div class="col-6 col-lg-3">
                <x-report-kpi :label="__('messages.report_attendance')" :value="$classRate.'%'" :meta="__('messages.days_recorded_of', ['recorded' => $summary['recorded_days'], 'total' => $summary['school_days']])" icon="bi-graph-up" tone="blue" :progress="$classRate" />
            </div>
        </div>
    @endif

    @if($class && $students->isNotEmpty())
        <div class="dashboard-card mb-3">
            <div class="dashboard-card-head">
                <h2>{{ __('messages.attendance_by_student') }}</h2>
                <span class="small text-muted">{{ __('messages.attendance_by_student_help') }}</span>
            </div>

            <div class="row g-3">
                @foreach($students as $student)
                    @php($studentSummary = $studentSummaries[$student->id])
                    @php($marked = $studentSummary['present'] + $studentSummary['late'] + $studentSummary['absent'])
                    @php($rate = $marked > 0 ? round((($studentSummary['present'] + $studentSummary['late']) / $marked) * 100, 1) : 0.0)
                    @php($tone = $marked === 0 ? 'none' : ($rate >= 90 ? 'good' : ($rate >= 75 ? 'watch' : 'risk')))
                    @php($initials = collect(preg_split('/\s+/', trim($student->name)))->filter()->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->take(2)->implode(''))
                    <div class="col-sm-6 col-xl-4">
                        <div class="dashboard-card att-card h-100">
                            <div class="att-card-top">
                                <span class="take-avatar">
                                    <span class="take-avatar-fallback">{{ $initials }}</span>
                                    @if($student->photo_path)
                                        <img src="{{ route('photos.students.show', $student) }}" alt="" loading="lazy" onerror="this.remove()">
                                    @endif
                                </span>
                                <span class="att-card-id">
                                    <a href="{{ route('students.show', $student) }}">{{ $student->name }}</a>
                                    <span>{{ $student->student_id }}</span>
                                </span>
                                <span class="badge att-status att-status--{{ $tone }}">
                                    {{ $tone === 'none' ? __('messages.not_marked') : ($tone === 'good' ? __('messages.status_good') : ($tone === 'watch' ? __('messages.status_watch') : __('messages.status_risk'))) }}
                                </span>
                            </div>

                            <div class="att-card-rate">
                                <span class="att-card-rate-value">{{ $rate }}%</span>
                                <span class="att-card-rate-label">{{ __('messages.rate_of_marks') }}</span>
                            </div>

                            <div class="progress att-rate-progress att-rate-progress--{{ $tone }}" style="height: 8px;" role="progressbar"
                                 aria-valuenow="{{ $rate }}" aria-valuemin="0" aria-valuemax="100">
                                <div class="progress-bar" style="width: {{ min(100, $rate) }}%"></div>
                            </div>

                            <div class="att-pills">
                                <span class="att-pill att-pill--present" title="{{ __('messages.present') }}"><i class="bi bi-check-lg"></i>{{ $studentSummary['present'] }}</span>
                                <span class="att-pill att-pill--late" title="{{ __('messages.late') }}"><i class="bi bi-clock"></i>{{ $studentSummary['late'] }}</span>
                                <span class="att-pill att-pill--absent" title="{{ __('messages.absent') }}"><i class="bi bi-x-lg"></i>{{ $studentSummary['absent'] }}</span>
                                <span class="att-pill att-pill--days" title="{{ __('messages.school_days') }}"><i class="bi bi-calendar3"></i>{{ $marked }}/{{ $studentSummary['school_days'] }}</span>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    @if($class && $students->isNotEmpty())
        <div class="dashboard-card mb-3">
            <div class="dashboard-card-head">
                <h2>{{ __('messages.attendance_trend') }}</h2>
                <span class="small text-muted">{{ __('messages.attendance_trend_help') }}</span>
            </div>

            <div class="attendance-trend-scroll">
                <div class="attendance-trend">
                    @foreach($days as $day)
                        @if(\App\Support\SchoolDays::isSchoolDay($day, $schoolDays))
                            @php($counts = $dailyCounts[$day->toDateString()])
                            <div class="attendance-trend-day">
                                <div class="attendance-trend-bars">
                                    <span class="attendance-trend-bar present" style="height: {{ round(($counts['present'] / $maxDaily) * 100) }}%"
                                          title="{{ __('messages.present') }}: {{ $counts['present'] }}"></span>
                                    <span class="attendance-trend-bar absent" style="height: {{ round(($counts['absent'] / $maxDaily) * 100) }}%"
                                          title="{{ __('messages.absent') }}: {{ $counts['absent'] }}"></span>
                                    <span class="attendance-trend-bar late" style="height: {{ round(($counts['late'] / $maxDaily) * 100) }}%"
                                          title="{{ __('messages.late') }}: {{ $counts['late'] }}"></span>
                                </div>
                                <span class="attendance-trend-date">{{ $day->format('d') }}</span>
                            </div>
                        @endif
                    @endforeach
                </div>
            </div>

            <div class="attendance-trend-legend">
                <span><i class="attendance-trend-dot present"></i>{{ __('messages.present') }}</span>
                <span><i class="attendance-trend-dot absent"></i>{{ __('messages.absent') }}</span>
                <span><i class="attendance-trend-dot late"></i>{{ __('messages.late') }}</span>
            </div>
        </div>
    @endif

    <div class="dashboard-card">
        @if(!$class || $students->isEmpty())
            <div class="empty-state">
                <div class="empty-state-icon"><i class="bi bi-calendar2-check"></i></div>
                <p class="text-muted mb-3">{{ $classes->isEmpty() ? __('messages.no_classes') : __('messages.no_attendance_students') }}</p>
                <a class="btn btn-primary" href="{{ $classes->isEmpty() ? route('classes.create') : route('students.create') }}">
                    <i class="bi bi-plus-lg me-1"></i>{{ $classes->isEmpty() ? __('messages.add_class') : __('messages.add_student') }}
                </a>
            </div>
        @else
            <div class="attendance-grid-head">
                <div>
                    <h2>{{ __('messages.attendance_grid') }}</h2>
                    <p>{{ __('messages.attendance_grid_help') }}</p>
                </div>
                <div class="attendance-grid-legend">
                    <span><span class="att-day att-day--present"><i class="bi bi-check-lg"></i></span>{{ __('messages.present') }}</span>
                    <span><span class="att-day att-day--late"><i class="bi bi-clock"></i></span>{{ __('messages.late') }}</span>
                    <span><span class="att-day att-day--absent"><i class="bi bi-x-lg"></i></span>{{ __('messages.absent') }}</span>
                    <span><span class="att-day att-day--off"></span>{{ __('messages.non_school_day') }}</span>
                </div>
            </div>

            <div class="table-responsive attendance-grid-scroll">
                <table class="table attendance-grid mb-0">
                    <thead>
                    <tr>
                        <th class="sticky-name">{{ __('messages.student_name') }}</th>
                        @foreach($days as $day)
                            @php($isFuture = $day->isAfter(now()->startOfDay()))
                            <th class="text-center {{ \App\Support\SchoolDays::isSchoolDay($day, $schoolDays) ? '' : 'non-school' }} {{ $isFuture ? 'future' : '' }}">
                                <div>{{ $day->format('D') }}</div>
                                <div class="small">{{ $day->format('d') }}</div>
                            </th>
                        @endforeach
                        <th class="text-center">{{ __('messages.report_attendance') }}</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($students as $student)
                        @php($studentSummary = $studentSummaries[$student->id])
                        <tr>
                            <td class="sticky-name">
                                <a href="{{ route('students.show', $student) }}">{{ $student->name }}</a>
                                <div class="small text-muted">{{ $student->student_id }}</div>
                            </td>
                            @foreach($days as $day)
                                @php($record = $attendance[$student->id][$day->toDateString()] ?? null)
                                @php($isSchoolDay = \App\Support\SchoolDays::isSchoolDay($day, $schoolDays))
                                @php($isFuture = $day->isAfter(now()->startOfDay()))
                                <td class="text-center attendance-cell {{ $isSchoolDay ? '' : 'non-school' }} {{ $isFuture ? 'future' : '' }}">
                                    @if($isSchoolDay && ! $isFuture)
                                        <a href="{{ route('attendance.take', ['class_id' => $class->id, 'date' => $day->toDateString()]) }}" class="att-day-link" title="{{ $day->format('j M Y') }}">
                                            @if($record?->status === 'present')
                                                <span class="att-day att-day--present"><i class="bi bi-check-lg"></i></span>
                                            @elseif($record?->status === 'absent')
                                                <span class="att-day att-day--absent"><i class="bi bi-x-lg"></i></span>
                                            @elseif($record?->status === 'late')
                                                <span class="att-day att-day--late"><i class="bi bi-clock"></i></span>
                                            @else
                                                <span class="att-day att-day--empty"></span>
                                            @endif
                                        </a>
                                    @endif
                                </td>
                            @endforeach
                            <td class="text-center">
                                @php($gridMarked = $studentSummary['present'] + $studentSummary['late'] + $studentSummary['absent'])
                                <span class="att-grid-rate">{{ $gridMarked > 0 ? round((($studentSummary['present'] + $studentSummary['late']) / $gridMarked) * 100, 1) : 0.0 }}%</span>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
