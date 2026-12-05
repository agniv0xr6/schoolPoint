@extends('layouts.print')

@section('title', __('messages.student_report'))

@section('content')
    <x-report-document :title="__('messages.student_report')" :period="$period" :print="true">
        @if($student)
            @include('admin.reports.partials.student', ['student' => $student, 'report' => $report, 'period' => $period])
        @else
            <div class="report-section"><p class="report-empty-note">{{ __('messages.report_no_student') }}</p></div>
        @endif
    </x-report-document>
@endsection
