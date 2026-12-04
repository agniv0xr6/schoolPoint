<div class="id-card id-card-teacher id-card-reverse">
    <div class="id-card-back-title">{{ __('messages.card_teacher_details') }}</div>
    <div class="id-card-back-school">
        <strong>{{ $schoolName }}</strong>
        @if($schoolAddress)<span>{{ $schoolAddress }}</span>@endif
        @if($schoolPhone)<span>{{ __('messages.phone') }}: {{ $schoolPhone }}</span>@endif
    </div>
    <div class="id-card-back-footer">
        <span>{{ __('messages.card_return_text') }}</span>
        <span>{{ __('messages.issued') }}: {{ $issued }}</span>
    </div>
</div>
