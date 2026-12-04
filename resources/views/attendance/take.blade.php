@extends('layouts.app')

@section('title', __('messages.take_attendance'))

@section('content')
    <div class="dashboard-heading">
        <div>
            <h1>{{ __('messages.take_attendance') }}</h1>
            <p>{{ $class->name }} · {{ \Carbon\Carbon::parse($date)->format('l, j M Y') }}</p>
        </div>
        <a class="btn btn-outline-secondary" href="{{ $isTeacher ? route('teacher.attendance') : route('attendance.index', ['class_id' => $class->id]) }}"><i class="bi bi-arrow-left me-1"></i>{{ __('messages.back') }}</a>
    </div>

    @if(! $isTeacher)
        <div class="dashboard-card mb-3">
            <form method="GET" action="{{ route('attendance.take') }}" class="row g-2 align-items-end">
                <div class="col-md-5">
                    <label class="form-label" for="class_id">{{ __('messages.class') }}</label>
                    <select class="form-select" id="class_id" name="class_id">
                        @foreach($classes as $option)
                            <option value="{{ $option->id }}" @selected($class->id === $option->id)>{{ $option->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="date">{{ __('messages.date') }}</label>
                    <input class="form-control" id="date" name="date" type="date" value="{{ $date }}">
                </div>
                <div class="col-md-2">
                    <button class="btn btn-primary" type="submit"><i class="bi bi-search me-1"></i>{{ __('messages.search') }}</button>
                </div>
            </form>
        </div>
    @endif

    <form method="POST" action="{{ $storeRoute }}" id="take-attendance-form">
        @csrf
        @if(! $isTeacher)
            <input type="hidden" name="class_id" value="{{ $class->id }}">
            <input type="hidden" name="date" value="{{ $date }}">
        @endif

        @if($students->isEmpty())
            <div class="dashboard-card">
                <div class="empty-state">
                    <div class="empty-state-icon"><i class="bi bi-people"></i></div>
                    <p class="text-muted mb-0">{{ __('messages.no_attendance_students') }}</p>
                </div>
            </div>
        @else
            <div class="dashboard-card mb-3 take-toolbar">
                <div class="take-toolbar-top">
                    <div class="take-toolbar-title">
                        <h2 class="h5 mb-0">{{ __('messages.class_roster') }}</h2>
                        <span class="badge rounded-pill take-count" id="roster-count">{{ $students->count() }}</span>
                    </div>

                    <div class="take-toolbar-actions">
                        <div class="take-search">
                            <i class="bi bi-search"></i>
                            <input type="search" class="form-control" id="roster-search"
                                   placeholder="{{ __('messages.search_roster') }}" aria-label="{{ __('messages.search_roster') }}"
                                   autocomplete="off">
                        </div>
                        <button class="btn btn-success" type="button" id="mark-all-present">
                            <i class="bi bi-check2-all me-1"></i>{{ __('messages.mark_all_present') }}
                        </button>
                    </div>
                </div>

                <div class="take-note">
                    <label class="form-label" for="note">{{ __('messages.attendance_note') }}</label>
                    <textarea class="form-control" id="note" name="note" rows="2">{{ $existing->first()?->note }}</textarea>
                </div>
            </div>

            <div class="take-list" id="take-list">
                @foreach($students as $student)
                    @php($record = $existing->get($student->id))
                    @php($moved = $record && (int) $record->class_id !== (int) $class->id)
                    @php($status = $record && ! $moved ? $record->status : null)
                    @php($initials = collect(preg_split('/\s+/', trim($student->name)))->filter()->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->take(2)->implode(''))
                    <div class="take-row {{ $moved ? 'is-moved' : '' }}" data-search="{{ \Illuminate\Support\Str::lower(trim($student->name.' '.$student->student_id)) }}">
                        <div class="take-row-who">
                            <span class="take-avatar">
                                <span class="take-avatar-fallback">{{ $initials }}</span>
                                @if($student->photo_path)
                                    <img src="{{ route('photos.students.show', $student) }}" alt="" loading="lazy" onerror="this.remove()">
                                @endif
                            </span>
                            <span class="take-row-id">
                                <a class="take-row-name" href="{{ route('students.show', $student) }}">{{ $student->name }}</a>
                                <span class="take-row-number">{{ $student->student_id }}</span>
                            </span>
                        </div>

                        @if($moved)
                            <span class="badge bg-warning text-dark take-moved-badge">
                                {{ __('messages.already_marked_in', ['class' => $record->schoolClass?->name ?? '—']) }}
                            </span>
                        @else
                            <div class="take-status" role="group" aria-label="{{ __('messages.attendance') }}">
                                @foreach(['present' => 'check-lg', 'late' => 'clock', 'absent' => 'x-lg'] as $value => $icon)
                                    <label class="take-status-btn take-status-btn--{{ $value }}" for="status-{{ $student->id }}-{{ $value }}">
                                        <input type="radio" name="statuses[{{ $student->id }}]" id="status-{{ $student->id }}-{{ $value }}"
                                               value="{{ $value }}" {{ $status === $value ? 'checked' : '' }}>
                                        <i class="bi bi-{{ $icon }}"></i>
                                        <span>{{ __('messages.'.$value) }}</span>
                                    </label>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>

            <p class="take-no-results text-muted" id="take-no-results" hidden>{{ __('messages.no_results') }}</p>

            <div class="take-bar" id="take-bar">
                <div class="take-bar-counts" aria-live="polite">
                    <span class="take-chip take-chip--present"><i class="bi bi-check-lg"></i><span data-count="present">0</span><span class="take-chip-label">&nbsp;{{ __('messages.present') }}</span></span>
                    <span class="take-chip take-chip--late"><i class="bi bi-clock"></i><span data-count="late">0</span><span class="take-chip-label">&nbsp;{{ __('messages.late') }}</span></span>
                    <span class="take-chip take-chip--absent"><i class="bi bi-x-lg"></i><span data-count="absent">0</span><span class="take-chip-label">&nbsp;{{ __('messages.absent') }}</span></span>
                    <span class="take-chip take-chip--none"><i class="bi bi-dash-circle"></i><span data-count="none">0</span><span class="take-chip-label">&nbsp;{{ __('messages.not_marked') }}</span></span>
                </div>
                <button class="btn btn-primary take-save" type="submit">
                    <i class="bi bi-check2 me-1"></i>{{ __('messages.save_attendance') }}
                </button>
            </div>
        @endif
    </form>
@endsection

@push('scripts')
<script>
(function () {
    const form = document.getElementById('take-attendance-form');
    if (!form) return;

    const list = document.getElementById('take-list');
    const search = document.getElementById('roster-search');
    const noResults = document.getElementById('take-no-results');
    const rosterCount = document.getElementById('roster-count');
    const rows = list ? Array.from(list.querySelectorAll('.take-row')) : [];

    function visibleRows() {
        return rows.filter((row) => !row.hidden);
    }

    function refreshCounts() {
        const counts = { present: 0, late: 0, absent: 0, none: 0 };

        rows.forEach((row) => {
            if (row.hidden) return;
            if (row.classList.contains('is-moved')) return;

            const checked = row.querySelector('input[type="radio"]:checked');
            if (checked && counts[checked.value] !== undefined) {
                counts[checked.value]++;
            } else {
                counts.none++;
            }
        });

        Object.keys(counts).forEach((key) => {
            const el = document.querySelector('[data-count="' + key + '"]');
            if (el) el.textContent = counts[key];
        });

        if (rosterCount) rosterCount.textContent = visibleRows().length;
    }

    function syncActive(input) {
        const group = input.closest('.take-status');
        if (!group) return;
        group.querySelectorAll('.take-status-btn').forEach((label) => {
            label.classList.toggle('is-active', label.querySelector('input') === input && input.checked);
        });
    }

    form.addEventListener('change', (event) => {
        if (event.target.matches('input[type="radio"][name^="statuses"]')) syncActive(event.target);
        refreshCounts();
    });

    // Programmatic changes (automation, "mark all present") do not fire `change`,
    // so the bar re-reads the form right before it goes out.
    form.addEventListener('submit', () => {
        form.querySelectorAll('input[type="radio"][name^="statuses"]').forEach(syncActive);
        refreshCounts();
    });

    document.getElementById('mark-all-present')?.addEventListener('click', () => {
        rows.forEach((row) => {
            if (row.hidden || row.classList.contains('is-moved')) return;
            const input = row.querySelector('input[type="radio"][value="present"]');
            if (input) {
                input.checked = true;
                syncActive(input);
            }
        });
        refreshCounts();
    });

    search?.addEventListener('input', () => {
        const query = search.value.trim().toLowerCase();
        rows.forEach((row) => {
            row.hidden = query !== '' && !(row.dataset.search || '').includes(query);
        });
        if (noResults) noResults.hidden = visibleRows().length !== 0;
        refreshCounts();
    });

    form.querySelectorAll('input[type="radio"][name^="statuses"]').forEach(syncActive);
    refreshCounts();
})();
</script>
@endpush
