<div class="id-card id-card-teacher id-card-reverse">
    <div class="id-card-back-title">{{ __('messages.card_identity_title') }}</div>

    <div class="id-card-qr"><img src="{{ $qrCode }}" alt="{{ $teacher->teacher_id }}"></div>

    <div class="id-card-back-copy">
        <span class="id-card-back-eyebrow">{{ __('messages.card_if_found') }}</span>

        @if($contact)
            <div class="id-card-back-group">
                <span class="id-card-back-label">{{ __('messages.card_found_call') }}</span>
                <strong>{{ $contact }}</strong>
            </div>
        @endif

        <div class="id-card-back-group">
            <span class="id-card-back-label">{{ __('messages.card_or_return') }}</span>
            <strong>{{ $schoolName }} {{ __('messages.card_office') }}</strong>
            @if($schoolAddress)
                <span>{{ $schoolAddress }}</span>
            @endif
            @if($schoolPhone)
                <span>{{ __('messages.card_school') }}: {{ $schoolPhone }}</span>
            @endif
        </div>
    </div>
</div>
