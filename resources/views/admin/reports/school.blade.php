@extends('layouts.app')

@section('title', __('messages.school_report'))

@section('content')
    <x-report-document :title="__('messages.school_report')" :period="$period">
        <x-slot:actions>
            <a class="btn btn-outline-primary" href="{{ route('reports.school.print', $period->query()) }}"><i class="bi bi-printer me-1"></i>{{ __('messages.print') }}</a>
            <a class="btn btn-outline-primary" href="{{ route('reports.school.csv', $period->query()) }}"><i class="bi bi-filetype-csv me-1"></i>{{ __('messages.download_csv') }}</a>
        </x-slot:actions>

        <x-slot:filter>
            <form method="GET" action="{{ route('reports.school') }}">
                <x-date-range :period="$period" />
            </form>
        </x-slot:filter>

        @include('admin.reports.partials.school', ['report' => $report, 'period' => $period])
    </x-report-document>
@endsection
