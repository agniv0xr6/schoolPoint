@php
    $statCards = [
        ['label' => 'messages.classes', 'value' => $classes->count(), 'icon' => 'bi-easel', 'route' => 'teacher.classes'],
        ['label' => 'messages.students', 'value' => $studentTotal, 'icon' => 'bi-people', 'route' => 'teacher.classes'],
        ['label' => 'messages.classes_marked_today', 'value' => $markedClasses.' / '.$classes->count(), 'icon' => 'bi-calendar2-check', 'route' => 'teacher.attendance'],
    ];
@endphp

<div class="row g-3 mb-3">
    @foreach($statCards as $stat)
        <div class="col-6 col-xl-4">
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

    @if(! $isSchoolDay)
        <div class="alert alert-secondary d-flex align-items-center gap-2">
            <i class="bi bi-calendar2" aria-hidden="true"></i>
            <span>{{ __('messages.no_school_today') }}</span>
        </div>
    @endif

<div class="dashboard-card">
    <div class="dashboard-card-head">
        <h2>{{ __('messages.classes_i_teach') }}</h2>
        <a class="btn btn-sm btn-outline-primary" href="{{ route('teacher.attendance') }}">
            <i class="bi bi-calendar2-check me-1"></i>{{ __('messages.attendance') }}
        </a>
    </div>

    @if($classes->isEmpty())
        <div class="empty-state">
            <div class="empty-state-icon"><i class="bi bi-easel"></i></div>
            <h2 class="h5">{{ __('messages.nothing_here') }}</h2>
            <p class="text-muted mb-0">{{ __('messages.no_teacher_classes') }}</p>
        </div>
    @else
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 data-table">
                <thead>
                    <tr>
                        <th>{{ __('messages.class_name') }}</th>
                        <th>{{ __('messages.student_count') }}</th>
                        <th>{{ __('messages.attendance_today') }}</th>
                        <th class="text-end">{{ __('messages.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                @foreach($classes as $class)
                    @php
                        $classCounts = $counts[$class->id] ?? collect();
                        $isClassTeacher = $teacher && (int) $class->class_teacher_id === (int) $teacher->id;
                    @endphp
                    <tr>
                        <td data-label="{{ __('messages.class_name') }}">
                            <div>{{ $class->name }}</div>
                            <div class="small text-muted">{{ $isClassTeacher ? __('messages.class_teacher') : __('messages.subject_teacher') }}</div>
                        </td>
                        <td data-label="{{ __('messages.student_count') }}">{{ $class->students_count }}</td>
                        <td data-label="{{ __('messages.attendance_today') }}">
                            @if(! $isSchoolDay)
                                <span class="badge bg-secondary">{{ __('messages.no_school_today') }}</span>
                            @elseif($classCounts->isNotEmpty())
                                <span class="badge bg-success">{{ __('messages.present') }}: {{ $classCounts->firstWhere('status', 'present')?->total ?? 0 }}</span>
                                <span class="badge bg-danger">{{ __('messages.absent') }}: {{ $classCounts->firstWhere('status', 'absent')?->total ?? 0 }}</span>
                                <span class="badge bg-warning text-dark">{{ __('messages.late') }}: {{ $classCounts->firstWhere('status', 'late')?->total ?? 0 }}</span>
                            @else
                                <span class="badge bg-secondary">{{ __('messages.not_marked') }}</span>
                            @endif
                        </td>
                        <td data-label="{{ __('messages.actions') }}" class="text-end">
                            @if($isSchoolDay)
                                <a class="btn btn-primary btn-sm" href="{{ route('teacher.attendance.take', $class) }}">
                                    <i class="bi bi-check2-square me-1"></i>{{ __('messages.take_today_attendance') }}
                                </a>
                            @endif
                            <a class="btn btn-outline-primary btn-sm" href="{{ route('teacher.classes.show', $class) }}">
                                {{ __('messages.view') }}
                            </a>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
