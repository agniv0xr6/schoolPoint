<div class="id-card id-card-student id-card-reverse">
    <div class="id-card-back-title">{{ __('messages.card_student_details') }}</div>
    <div class="id-card-back-row"><span>{{ __('messages.guardian_name') }}</span><strong>{{ $student->guardian_name }}</strong></div>
    <div class="id-card-back-row"><span>{{ __('messages.guardian_phone') }}</span><strong>{{ $student->guardian_phone }}</strong></div>
    @if($student->address)
        <div class="id-card-back-row"><span>{{ __('messages.address') }}</span><strong>{{ $student->address }}</strong></div>
    @endif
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
