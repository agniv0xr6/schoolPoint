<div class="id-card id-card-teacher id-card-front">
    <div class="id-card-band">
        <div class="id-card-brand">
            @if(\App\Models\Setting::get('school_logo_path'))
                <img src="{{ asset('storage/'.\App\Models\Setting::get('school_logo_path')) }}" alt="">
            @endif
            <span>{{ $schoolName }}</span>
        </div>
        <span class="id-card-role">{{ __('messages.card_role_teacher') }}</span>
    </div>

    <div class="id-card-photo">
        <img src="{{ route('photos.teachers.show', $teacher) }}" alt="{{ $teacher->user->name }}">
    </div>

    <div class="id-card-details">
        <div class="id-card-name">{{ $teacher->user->name }}</div>
        <div class="id-card-id">{{ $teacher->teacher_id }}</div>

        <div class="id-card-facts">
            <div class="id-card-fact">
                <span>{{ __('messages.subjects') }}</span>
                <strong>{{ $subjects ?: '-' }}</strong>
            </div>
            <div class="id-card-fact">
                <span>{{ __('messages.issued') }}</span>
                <strong>{{ $issued }}</strong>
            </div>
            <div class="id-card-fact">
                <span>{{ __('messages.card_expires_label') }}</span>
                <strong class="id-card-expiry" data-expires="{{ $expires }}">{{ $expires }}</strong>
            </div>
        </div>
    </div>

    <div class="id-card-stripe"></div>
</div>
