@extends('layouts.print')

@section('title', __('messages.school_report'))

@section('content')
    <x-report-document :title="__('messages.school_report')" :period="$period" :print="true">
        @include('admin.reports.partials.school', ['report' => $report, 'period' => $period])
    </x-report-document>
@endsection
