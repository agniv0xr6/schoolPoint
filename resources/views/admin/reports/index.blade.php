@extends('layouts.app')

@section('title', __('messages.reports'))

@section('content')
    <div class="dashboard-heading">
        <div>
            <h1>{{ __('messages.reports') }}</h1>
            <p>{{ __('messages.reports_landing_help') }}</p>
        </div>
    </div>

    <div class="row g-3">
        @foreach([
            ['route' => 'reports.school', 'title' => 'school_report', 'help' => 'school_report_help', 'icon' => 'bi-graph-up-arrow'],
            ['route' => 'reports.classes', 'title' => 'class_report', 'help' => 'class_report_help', 'icon' => 'bi-buildings'],
            ['route' => 'reports.students', 'title' => 'student_report', 'help' => 'student_report_help', 'icon' => 'bi-person-lines-fill'],
            ['route' => 'reports.teachers', 'title' => 'teacher_report', 'help' => 'teacher_report_help', 'icon' => 'bi-person-video2'],
            ['route' => 'reports.subjects', 'title' => 'subject_report', 'help' => 'subject_report_help', 'icon' => 'bi-journal-bookmark'],
        ] as $link)
            <div class="col-md-6 col-xl-4">
                <a class="dashboard-card report-card h-100" href="{{ route($link['route'], $period->query()) }}">
                    <span class="report-card-icon"><i class="bi {{ $link['icon'] }}" aria-hidden="true"></i></span>
                    <span class="report-card-copy">
                        <span class="report-card-title">{{ __('messages.'.$link['title']) }}</span>
                        <span class="report-card-help">{{ __('messages.'.$link['help']) }}</span>
                    </span>
                    <i class="bi bi-arrow-right report-card-arrow" aria-hidden="true"></i>
                </a>
            </div>
        @endforeach
    </div>
@endsection
