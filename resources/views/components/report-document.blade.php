@props([
    'title',
    'period',
    'print' => false,
])

@php
    $schoolName = \App\Models\Setting::get('school_name', config('app.name'));
    $schoolLogo = \App\Models\Setting::get('school_logo_path');
    $schoolAddress = \App\Models\Setting::get('school_address');
    $schoolPhone = \App\Models\Setting::get('school_phone');
@endphp

<style>
    @media print {
        @page {
            size: A4 portrait;
            margin: 15mm;
            @bottom-center {
                content: "Page " counter(page) " of " counter(pages);
                color: #64748b;
                font-family: Inter, system-ui, sans-serif;
                font-size: 8pt;
            }
        }

        main.container {
            max-width: none;
            padding: 0 !important;
        }

        .report-document {
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
    }
</style>

<div class="report-document">
    <header class="report-head">
        <div class="report-head-school">
            @if($schoolLogo)
                <img src="{{ asset('storage/'.$schoolLogo) }}" alt="{{ $schoolName }}">
            @endif
            <div>
                <strong>{{ $schoolName }}</strong>
                @if($schoolAddress)<span>{{ $schoolAddress }}</span>@endif
                @if($schoolPhone)<span>{{ $schoolPhone }}</span>@endif
            </div>
        </div>

        <div class="report-head-title">
            <h1>{{ $title }}</h1>
            <p>{{ $period->display() }}</p>
        </div>

        <div class="report-head-meta">
            @if(! $print && isset($actions))
                <div class="report-actions screen-only">{{ $actions }}</div>
            @endif
            <span class="report-printed">{{ __('messages.printed_on', ['date' => now()->format('j M Y')]) }}</span>
        </div>
    </header>

    @if(! $print && isset($filter))
        <div class="report-filter-card screen-only">{{ $filter }}</div>
    @endif

    {{ $slot }}
</div>
