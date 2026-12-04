@extends('layouts.app')

@section('title', __('messages.teachers'))

@section('content')
    <div class="dashboard-heading">
        <div>
            <h1>{{ __('messages.teachers') }}</h1>
            <p>{{ __('messages.teacher_list_help') }}</p>
        </div>
                <div class="d-flex flex-wrap gap-2">
            @can('viewAny', \App\Models\Teacher::class)
                <a class="btn btn-outline-secondary" href="{{ route('teachers.id-cards', ['print' => 1]) }}"><i class="bi bi-download me-1"></i>{{ __('messages.download_id_cards') }}</a>
            @endcan
            <a class="btn btn-primary" href="{{ route('teachers.create') }}"><i class="bi bi-plus-lg me-1"></i>{{ __('messages.add_teacher') }}</a>
        </div>
    </div>

    <div class="dashboard-card mb-3">
        <form method="GET" action="{{ route('teachers.index') }}" class="row g-2 align-items-end">
            <div class="col-md-6">
                <label class="form-label" for="search">{{ __('messages.search') }}</label>
                <input class="form-control" id="search" name="search" value="{{ $search }}" placeholder="{{ __('messages.search_teachers') }}">
            </div>
            <div class="col-md-3">
                <label class="form-label" for="status">{{ __('messages.filter') }}</label>
                <select class="form-select" id="status" name="status">
                    <option value="all" @selected($status === 'all')>{{ __('messages.all') }}</option>
                    <option value="active" @selected($status === 'active')>{{ __('messages.active') }}</option>
                    <option value="inactive" @selected($status === 'inactive')>{{ __('messages.inactive') }}</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button class="btn btn-primary" type="submit"><i class="bi bi-search me-1"></i>{{ __('messages.search') }}</button>
                <a class="btn btn-outline-secondary" href="{{ route('teachers.index') }}">{{ __('messages.clear_filters') }}</a>
            </div>
        </form>
    </div>

    <div class="dashboard-card">
        @if($teachers->count() === 0)
            <div class="empty-state">
                <div class="empty-state-icon"><i class="bi bi-person-video2"></i></div>
                <h2 class="h5">{{ __('messages.nothing_here') }}</h2>
                @if($search !== '' || $status !== 'all')
                    <p class="text-muted mb-3">{{ __('messages.no_results') }}</p>
                    <a class="btn btn-outline-primary" href="{{ route('teachers.index') }}">{{ __('messages.clear_filters') }}</a>
                @else
                    <p class="text-muted mb-3">{{ __('messages.no_teachers') }}</p>
                    <a class="btn btn-primary" href="{{ route('teachers.create') }}"><i class="bi bi-plus-lg me-1"></i>{{ __('messages.add_teacher') }}</a>
                @endif
            </div>
        @else
            <p class="d-md-none text-muted small mb-2">{{ __('messages.table_scroll_hint') }}</p>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 data-table">
                    <thead>
                    <tr>
                        <th>{{ __('messages.teacher_name') }}</th>
                        <th>{{ __('messages.phone') }}</th>
                        <th>{{ __('messages.status') }}</th>
                        <th class="text-end">{{ __('messages.actions') }}</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($teachers as $teacher)
                        <tr>
                            <td data-label="{{ __('messages.teacher_name') }}">
                                <div class="person-cell">
                                    <span class="person-avatar">
                                        @if($teacher->photo_path)
                                            <img src="{{ route('photos.teachers.show', $teacher) }}" alt="">
                                        @else
                                            {{ strtoupper(mb_substr($teacher->user->name, 0, 1)) }}
                                        @endif
                                    </span>
                                    <span class="person-copy">
                                        <a class="person-name" href="{{ route('teachers.show', $teacher) }}">{{ $teacher->user->name }}</a>
                                        <span class="person-meta">{{ $teacher->teacher_id }} &middot; {{ $teacher->user->username }}</span>
                                    </span>
                                </div>
                            </td>
                            <td data-label="{{ __('messages.phone') }}">{{ $teacher->phone ?: '-' }}</td>
                            <td data-label="{{ __('messages.status') }}">
                                <span class="badge {{ $teacher->status === 'active' ? 'bg-success' : 'bg-secondary' }}">
                                    {{ $teacher->status === 'active' ? __('messages.active') : __('messages.inactive') }}
                                </span>
                                @if(\App\Support\IdCardEligibility::teacherMissing($teacher))
                                    <span class="badge bg-warning ms-1">{{ __('messages.incomplete') }}</span>
                                @endif
                            </td>
                            <td data-label="{{ __('messages.actions') }}" class="text-end">
                                <a class="icon-btn" href="{{ route('teachers.show', $teacher) }}" title="{{ __('messages.view') }}" aria-label="{{ __('messages.view') }}"><i class="bi bi-eye"></i></a>
                                <a class="icon-btn" href="{{ route('teachers.edit', $teacher) }}" title="{{ __('messages.edit') }}" aria-label="{{ __('messages.edit') }}"><i class="bi bi-pencil"></i></a>
                                <form class="d-inline" method="POST" action="{{ route('teachers.reset-password', $teacher) }}" onsubmit="return confirm('{{ __('messages.reset_password_confirm') }}')">
                                    @csrf
                                    <button class="icon-btn" type="submit" title="{{ __('messages.reset_password') }}" aria-label="{{ __('messages.reset_password') }}"><i class="bi bi-key"></i></button>
                                </form>
                                @if($teacher->status === 'active')
                                    <form class="d-inline" method="POST" action="{{ route('teachers.deactivate', $teacher) }}" onsubmit="return confirm('{{ __('messages.deactivate_confirm') }}')">
                                        @csrf
                                        <button class="icon-btn icon-btn--danger" type="submit" title="{{ __('messages.deactivate') }}" aria-label="{{ __('messages.deactivate') }}"><i class="bi bi-person-x"></i></button>
                                    </form>
                                @else
                                    <form class="d-inline" method="POST" action="{{ route('teachers.reactivate', $teacher) }}">
                                        @csrf
                                        <button class="icon-btn icon-btn--success" type="submit" title="{{ __('messages.reactivate') }}" aria-label="{{ __('messages.reactivate') }}"><i class="bi bi-person-check"></i></button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $teachers->links() }}</div>
        @endif
    </div>
@endsection
