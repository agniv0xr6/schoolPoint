@extends('layouts.app')

@section('title', __('messages.dashboard'))

@section('content')
    <div class="dashboard-heading">
        <div>
            <h1>{{ __('messages.dashboard') }}</h1>
            <p>{{ $user->isAdmin() ? __('messages.dashboard_help') : __('messages.dashboard_teacher_help') }}</p>
        </div>
        @if($user->isAdmin())
            @if(($stats['classes'] ?? 0) > 0)
                <a class="btn btn-primary" href="{{ route('attendance.take', ['date' => $today]) }}">
                    <i class="bi bi-calendar2-check me-1" aria-hidden="true"></i>{{ __('messages.view_attendance') }}
                </a>
            @else
                <a class="btn btn-primary" href="{{ route('classes.create') }}">
                    <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>{{ __('messages.add_class') }}
                </a>
            @endif
        @else
            <a class="btn btn-primary" href="{{ route('teacher.attendance') }}">
                <i class="bi bi-calendar2-check me-1" aria-hidden="true"></i>{{ __('messages.view_attendance') }}
            </a>
        @endif
    </div>

    @if($user->isAdmin())
        @include('dashboard.admin')
    @else
        @include('dashboard.teacher')
    @endif
@endsection
