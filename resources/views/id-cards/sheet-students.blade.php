@extends('layouts.print')

@section('title', __('messages.print_id_cards').' '.$class->name)

@push('styles')
<style>
    @page { size: A4 portrait; margin: 10mm; }
    body { margin: 0; background: #fff; }
    main.container { max-width: none; padding: 0 !important; }
    .sheet-page { display: grid; grid-template-columns: repeat(2, 85.6mm); grid-auto-rows: 54mm; gap: 4mm; justify-content: center; margin-bottom: 8mm; }
    @media print {
        .screen-only { display: none !important; }
        .sheet-page { break-after: page; page-break-after: always; }
        .sheet-page:last-child { break-after: auto; page-break-after: auto; }
    }
</style>
@endpush

@section('content')
    <div class="screen-only">
        <div class="d-flex justify-content-between align-items-center gap-3 mb-3">
            <div>
                <h1 class="h5 mb-1">{{ __('messages.print_id_cards') }} &middot; {{ $class->name }}</h1>
                <p class="text-muted small mb-0">{{ __('messages.sheet_help') }}</p>
            </div>
            <button class="btn btn-primary" type="button" onclick="window.print()"><i class="bi bi-printer me-1"></i>{{ __('messages.print') }}</button>
        </div>
        @if($skipped->isNotEmpty())
            <div class="dashboard-card mb-3">
                <h2 class="h6">{{ __('messages.cards_skipped') }}: {{ $skipped->count() }}</h2>
                <ul class="mb-0 text-muted small">
                    @foreach($skipped as $student)
                        <li>{{ $student->name }} ({{ $student->student_id }})</li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>

    @foreach($ready->chunk(8) as $page)
        <div class="sheet-page">
            @foreach($page as $student)
                @php($qrCode = $qrs[$student->id])
                @include('id-cards.partials.student-front')
            @endforeach
        </div>
    @endforeach
@endsection
