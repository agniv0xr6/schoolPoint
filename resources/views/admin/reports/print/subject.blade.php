@extends('layouts.print')

@section('title', __('messages.subject_report'))

@section('content')
    <x-report-document :title="__('messages.subject_report')" :period="$period" :print="true">
        @if($subject)
            @include('admin.reports.partials.subject', ['subject' => $subject, 'report' => $report, 'period' => $period])
        @else
            <div class="report-section"><p class="report-empty-note">{{ __('messages.report_no_subjects') }}</p></div>
        @endif
    </x-report-document>
@endsection
