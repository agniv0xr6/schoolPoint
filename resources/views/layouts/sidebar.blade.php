@php
    $adminGroups = [
        'daily' => [
            ['route' => 'dashboard', 'label' => 'messages.dashboard', 'icon' => 'bi-grid', 'active' => request()->routeIs('dashboard')],
            ['route' => 'attendance.index', 'label' => 'messages.attendance', 'icon' => 'bi-calendar2-check', 'active' => request()->routeIs('attendance.*')],
            ['route' => 'fees.index', 'label' => 'messages.fees', 'icon' => 'bi-cash-stack', 'active' => request()->routeIs('fees.*')],
        ],
        'people' => [
            ['route' => 'students.index', 'label' => 'messages.students', 'icon' => 'bi-people', 'active' => request()->routeIs('students.*')],
            ['route' => 'teachers.index', 'label' => 'messages.teachers', 'icon' => 'bi-person-video2', 'active' => request()->routeIs('teachers.*')],
        ],
        'school' => [
            ['route' => 'classes.index', 'label' => 'messages.classes', 'icon' => 'bi-buildings', 'active' => request()->routeIs('classes.*')],
            ['route' => 'subjects.index', 'label' => 'messages.subjects', 'icon' => 'bi-journal-bookmark', 'active' => request()->routeIs('subjects.*')],
            ['route' => 'settings.edit', 'label' => 'messages.settings', 'icon' => 'bi-gear', 'active' => request()->routeIs('settings.*')],
        ],
        'reports' => [
            ['route' => 'reports.index', 'label' => 'messages.reports', 'icon' => 'bi-graph-up', 'active' => request()->routeIs('reports.*')],
        ],
    ];

    $teacherGroups = [
        'daily' => [
            ['route' => 'dashboard', 'label' => 'messages.dashboard', 'icon' => 'bi-grid', 'active' => request()->routeIs('dashboard')],
            ['route' => 'teacher.attendance', 'label' => 'messages.attendance', 'icon' => 'bi-calendar2-check', 'active' => request()->routeIs('teacher.attendance')],
        ],
        'school' => [
            ['route' => 'teacher.classes', 'label' => 'messages.my_classes', 'icon' => 'bi-easel', 'active' => request()->routeIs('teacher.classes*')],
        ],
    ];

    $groups = auth()->user()->isAdmin() ? $adminGroups : $teacherGroups;
@endphp

<div id="appSidebar" class="app-sidebar collapse d-md-flex">
    <div class="sidebar-brand-wrap">
        <a class="sidebar-brand" href="{{ route('dashboard') }}">
            @if($schoolLogo)
                <img src="{{ asset('storage/'.$schoolLogo) }}" alt="{{ $schoolName }}" style="width: 36px; height: 36px; object-fit: contain; border-radius: 8px; background: #fff; padding: 3px;">
            @else
                <span class="brand-mark"><i class="bi bi-mortarboard-fill" aria-hidden="true"></i></span>
            @endif
            <span class="brand-copy">
                <strong>{{ $schoolName }}</strong>
                <small>{{ __('messages.tagline') }}</small>
            </span>
        </a>
        <button class="sidebar-close" type="button" data-bs-toggle="collapse"
                data-bs-target="#appSidebar" aria-controls="appSidebar"
                aria-expanded="true" aria-label="{{ __('messages.close_menu') }}">&times;</button>
    </div>

    <div class="sidebar-inner">
        @foreach($groups as $group => $items)
            <div class="sidebar-group">
                <div class="sidebar-group-label">{{ __('messages.group_'.$group) }}</div>
                <ul class="nav flex-column">
                    @foreach($items as $item)
                        <li class="nav-item">
                            <a class="nav-link {{ $item['active'] ? 'active' : '' }}" href="{{ route($item['route']) }}"
                               @if($item['active']) aria-current="page" @endif>
                                <i class="bi {{ $item['icon'] }}" aria-hidden="true"></i>
                                <span class="sidebar-label">{{ __($item['label']) }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </div>
</div>
