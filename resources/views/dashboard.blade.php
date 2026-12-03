@extends('layouts.app')

@section('title', __('messages.dashboard'))

@section('content')
    <div class="dashboard-heading">
        <div>
            <h1>{{ __('messages.dashboard') }}</h1>
            <p>{{ \Carbon\Carbon::now()->format('l, j F Y') }}</p>
        </div>
    </div>

    @if($user->isAdmin())
        @include('dashboard.admin')
    @else
        @include('dashboard.teacher')
    @endif
@endsection
