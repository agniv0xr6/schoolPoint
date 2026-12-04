<div class="id-card id-card-student">
    <div class="id-card-header">
        <div class="id-card-school">
            @if(\App\Models\Setting::get('school_logo_path'))
                <img src="{{ asset('storage/'.\App\Models\Setting::get('school_logo_path')) }}" alt="">
            @endif
            <span>{{ $schoolName }}</span>
        </div>
        <span class="id-card-role">{{ __('messages.card_role_student') }}</span>
    </div>
    <div class="id-card-body">
        <div class="id-card-photo">
            <img src="{{ route('photos.students.show', $student) }}" alt="{{ $student->name }}">
        </div>
        <div class="id-card-details">
            <div class="id-card-name">{{ $student->name }}</div>
            <div class="id-card-line"><span>{{ __('messages.student_id') }}</span><strong>{{ $student->student_id }}</strong></div>
            <div class="id-card-line"><span>{{ __('messages.class') }}</span><strong>{{ $student->schoolClass?->name ?? '-' }}</strong></div>
            <div class="id-card-line"><span>{{ __('messages.date_of_birth') }}</span><strong>{{ $student->date_of_birth?->format('j M Y') ?? '-' }}</strong></div>
            <div class="id-card-line"><span>{{ __('messages.joined_year') }}</span><strong>{{ optional($student->admission_date)->year ?? $student->created_at->year }}</strong></div>
        </div>
        <div class="id-card-qr"><img src="{{ $qrCode }}" alt="{{ $student->student_id }}"></div>
    </div>
</div>
