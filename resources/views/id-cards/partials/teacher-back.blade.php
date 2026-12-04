<div class="id-card id-card-teacher id-card-reverse">
    <div class="id-card-back-title">{{ __('messages.card_identity_title') }}</div>

    <div class="id-card-qr"><img src="{{ $qrCode }}" alt="{{ $teacher->teacher_id }}"></div>

    <div class="id-card-back-copy">
        <span class="id-card-back-eyebrow">{{ __('messages.card_if_found') }}</span>
        <p>
            {{ __('messages.card_return_to') }}
            <strong>{{ $schoolName }}</strong>@if($schoolAddress), {{ $schoolAddress }}@endif.
        </p>
    </div>

    <div class="id-card-back-contacts">
        @if($contact)
            <div><span>{{ __('messages.card_emergency_contact') }}</span><strong>{{ $contact }}</strong></div>
        @endif
        @if($schoolPhone)
            <div><span>{{ __('messages.card_school_office') }}</span><strong>{{ $schoolPhone }}</strong></div>
        @endif
    </div>

    <div class="id-card-back-footer">
        <span>{{ __('messages.issued') }} <strong>{{ $issued }}</strong></span>
        <span class="id-card-expiry" data-expires="{{ $expires }}">{{ __('messages.card_expires', ['date' => $expires]) }}</span>
    </div>
</div>
