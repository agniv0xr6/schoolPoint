<div class="id-card id-card-teacher">
    <div class="id-card-header">
        <div class="id-card-school">
            @if(\App\Models\Setting::get('school_logo_path'))
                <img src="{{ asset('storage/'.\App\Models\Setting::get('school_logo_path')) }}" alt="">
            @endif
            <span>{{ $schoolName }}</span>
        </div>
        <span class="id-card-role">{{ __('messages.card_role_teacher') }}</span>
    </div>
    <div class="id-card-body">
        <div class="id-card-photo">
            <img src="{{ route('photos.teachers.show', $teacher) }}" alt="{{ $teacher->user->name }}">
        </div>
        <div class="id-card-details">
            <div class="id-card-name">{{ $teacher->user->name }}</div>
            <div class="id-card-line"><span>{{ __('messages.teacher_id') }}</span><strong>{{ $teacher->teacher_id }}</strong></div>
            <div class="id-card-line"><span>{{ __('messages.subjects') }}</span><strong>{{ $subjects ?: '-' }}</strong></div>
            <div class="id-card-line"><span>{{ __('messages.phone') }}</span><strong>{{ $teacher->phone }}</strong></div>
        </div>
        <div class="id-card-qr"><img src="{{ $qrCode }}" alt="{{ $teacher->teacher_id }}"></div>
    </div>
</div>
