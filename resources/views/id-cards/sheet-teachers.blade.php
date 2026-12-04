@extends('layouts.print')

@section('title', __('messages.print_id_cards').' '.__('messages.teachers'))

@push('styles')
<style>
    @page { size: A4 portrait; margin: 8mm; }
    body { margin: 0; background: #fff; }
    main.container { max-width: none; padding: 0 !important; }
    .sheet-page { display: grid; grid-template-columns: repeat(3, 54mm); grid-auto-rows: 85.6mm; gap: 3mm 5mm; justify-content: center; margin-bottom: 8mm; }
    .sheet-slot { position: relative; width: 54mm; height: 85.6mm; }
    /* Thin cut guides, drawn in the gap between cards. */
    .sheet-slot::after { content: ''; position: absolute; inset: -1.5mm; border: 0.15mm dashed #b8c2d2; pointer-events: none; }
    /* Screen preview: show the A4 sheet as a piece of paper. */
    @media screen and (min-width: 992px) {
        .sheet-page {
            box-sizing: border-box;
            width: max-content;
            margin-inline: auto;
            padding: 8mm;
            background: #fff;
            border: 1px solid #e6e8ec;
            border-radius: 6px;
            box-shadow: 0 12px 32px rgba(15, 27, 45, 0.08);
        }
    }
    /* Phone: one card per row so nothing runs off the screen. */
    @media screen and (max-width: 991.98px) {
        .sheet-page {
            grid-template-columns: 1fr;
            grid-auto-rows: auto;
            justify-items: center;
            gap: 14px;
            margin-bottom: 16px;
        }
        .sheet-slot { width: 54mm; }
    }
    @media print {
        .screen-only { display: none !important; }
        .sheet-page { margin-bottom: 0; break-after: page; page-break-after: always; }
        .sheet-page:last-child { break-after: auto; page-break-after: auto; }
    }
</style>
@endpush

@section('content')
    <div class="screen-only">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
            <div>
                <h1 class="h5 mb-1">{{ __('messages.print_id_cards') }} &middot; {{ __('messages.teachers') }}</h1>
                <p class="text-muted small mb-0">{{ __('messages.sheet_help') }}</p>
            </div>
            <button class="btn btn-primary text-nowrap" type="button" onclick="window.print()"><i class="bi bi-printer me-1"></i>{{ __('messages.print') }}</button>
        </div>
        @if($skipped->isNotEmpty())
            <div class="dashboard-card mb-3">
                <h2 class="h6">{{ __('messages.cards_skipped') }}: {{ $skipped->count() }}</h2>
                <ul class="mb-0 text-muted small">
                    @foreach($skipped as $teacher)
                        <li>{{ $teacher->user->name }} ({{ $teacher->teacher_id ?: '-' }})</li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>

    @foreach($ready->chunk(9) as $page)
        @php
            $page = $page->values();
        @endphp
        <div class="sheet-page">
            @foreach($page as $teacher)
                @php
                    $qrCode = $qrs[$teacher->id];
                    $subjects = \App\Support\IdCardEligibility::subjects($teacher);
                    $contact = $teacher->phone;
                @endphp
                <div class="sheet-slot">@include('id-cards.partials.teacher-front')</div>
            @endforeach
        </div>

        <div class="sheet-page">
            @foreach($page->chunk(3) as $row)
                @foreach($row->reverse() as $teacher)
                    @php
                        $qrCode = $qrs[$teacher->id];
                        $subjects = \App\Support\IdCardEligibility::subjects($teacher);
                        $contact = $teacher->phone;
                    @endphp
                    <div class="sheet-slot">@include('id-cards.partials.teacher-back')</div>
                @endforeach
            @endforeach
        </div>
    @endforeach

    @if(request()->boolean('print'))
        <script>window.addEventListener('load', function () { window.print(); });</script>
    @endif
@endsection
