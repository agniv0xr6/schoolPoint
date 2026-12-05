@extends('layouts.app')

@section('title', __('messages.teacher_report'))

@section('content')
    <x-report-document :title="__('messages.teacher_report')" :period="$period">
        <x-slot:actions>
            @if($teacher)
                @php($reportQuery = array_merge(['teacher_id' => $teacher->id], $period->query()))
                <a class="btn btn-outline-primary" href="{{ route('reports.teachers.print', $reportQuery) }}"><i class="bi bi-printer me-1"></i>{{ __('messages.print') }}</a>
                <a class="btn btn-outline-primary" href="{{ route('reports.teachers.csv', $reportQuery) }}"><i class="bi bi-filetype-csv me-1"></i>{{ __('messages.download_csv') }}</a>
            @endif
        </x-slot:actions>

        <x-slot:filter>
            <form method="GET" action="{{ route('reports.teachers') }}">
                <div class="row g-2 align-items-end mb-3">
                    <div class="col-md-6">
                        <label class="form-label" for="teacher_id">{{ __('messages.teacher') }}</label>
                        <select class="form-select" id="teacher_id" name="teacher_id">
                            @foreach($teachers as $option)
                                <option value="{{ $option->id }}" @selected($teacher?->id === $option->id)>
                                    {{ $option->user?->name }} ({{ $option->user?->username }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <x-date-range :period="$period" />
            </form>
        </x-slot:filter>

        @if($teacher)
            @include('admin.reports.partials.teacher', ['teacher' => $teacher, 'report' => $report, 'period' => $period])
        @else
            <div class="report-section">
                <p class="report-empty-note">{{ __('messages.report_no_teachers') }}</p>
                <a class="btn btn-primary" href="{{ route('teachers.create') }}">{{ __('messages.add_teacher') }}</a>
            </div>
        @endif
    </x-report-document>
@endsection
