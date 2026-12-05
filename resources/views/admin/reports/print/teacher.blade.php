@extends('layouts.print')

@section('title', __('messages.teacher_report'))

@section('content')
    <x-report-document :title="__('messages.teacher_report')" :period="$period" :print="true">
        @if($teacher)
            @include('admin.reports.partials.teacher', ['teacher' => $teacher, 'report' => $report, 'period' => $period])
        @else
            <div class="report-section"><p class="report-empty-note">{{ __('messages.report_no_teachers') }}</p></div>
        @endif
    </x-report-document>
@endsection
