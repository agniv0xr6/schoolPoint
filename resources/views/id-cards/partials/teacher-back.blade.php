<div class="id-card id-card-teacher id-card-reverse">
    <div class="id-card-back-title">{{ __('messages.card_identity_title') }}</div>

    <div class="id-card-qr"><img src="{{ $qrCode }}" alt="{{ $teacher->teacher_id }}"></div>

    <p class="id-card-back-copy">
        {{ __('messages.card_found_call') }}
        <strong>{{ $contact }}</strong>
        {{ __('messages.card_or_return') }}
        <strong>{{ $schoolName }}</strong>@if($schoolAddress), {{ $schoolAddress }}@endif.
    </p>

    <div class="id-card-back-footer">
        @if($schoolPhone)
            <span>{{ __('messages.card_school_phone') }}: <strong>{{ $schoolPhone }}</strong></span>
        @endif
        <span class="id-card-expiry" data-expires="{{ $expires }}">{{ __('messages.card_expires', ['date' => $expires]) }}</span>
    </div>
</div>
