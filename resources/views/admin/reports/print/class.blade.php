@extends('layouts.print')

@section('title', __('messages.class_report'))

@section('content')
    <x-report-document :title="__('messages.class_report')" :period="$period" :print="true">
        @if($class)
            @include('admin.reports.partials.class', ['class' => $class, 'report' => $report, 'period' => $period])
        @else
            <div class="report-section"><p class="report-empty-note">{{ __('messages.report_no_classes') }}</p></div>
        @endif
    </x-report-document>
@endsection
