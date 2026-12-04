@extends('layouts.print')

@section('title', __('messages.id_card').' '.$teacher->teacher_id)

@push('styles')
<style>
    @page { size: 85.6mm 54mm; margin: 0; }
    body { margin: 0; background: #fff; }
    main.container { max-width: none; padding: 0 !important; }
    .screen-only { padding: 16px; }
    @media print {
        .screen-only { display: none !important; }
        .id-card + .id-card { break-before: page; page-break-before: always; }
    }
</style>
@endpush

@section('content')
    <div class="screen-only d-flex justify-content-between align-items-center gap-3 mb-3">
        <div>
            <h1 class="h5 mb-1">{{ __('messages.id_card') }} &middot; {{ $teacher->user->name }}</h1>
            <p class="text-muted small mb-0">{{ __('messages.card_print_help') }}</p>
        </div>
        <button class="btn btn-primary" type="button" onclick="window.print()"><i class="bi bi-printer me-1"></i>{{ __('messages.print') }}</button>
    </div>

    @include('id-cards.partials.teacher-front')
    @include('id-cards.partials.teacher-back')
@endsection
