@extends('layouts.app')

@section('title', __('messages.school_report'))

@section('content')
    <div class="dashboard-heading">
        <div>
            <h1>{{ __('messages.school_report') }}</h1>
            <p>{{ __('messages.reports_help') }} &middot; {{ $period->display() }}</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-outline-primary" href="{{ route('reports.school.print', $period->query()) }}"><i class="bi bi-printer me-1"></i>{{ __('messages.print') }}</a>
            <a class="btn btn-outline-primary" href="{{ route('reports.school.csv', $period->query()) }}"><i class="bi bi-filetype-csv me-1"></i>{{ __('messages.download_csv') }}</a>
        </div>
    </div>

    <div class="dashboard-card mb-3">
        <form method="GET" action="{{ route('reports.school') }}">
            <x-date-range :period="$period" />
        </form>
    </div>

    @include('admin.reports.partials.school', ['report' => $report, 'period' => $period])
@endsection
