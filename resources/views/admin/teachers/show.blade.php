@extends('layouts.app')

@section('title', __('messages.teacher_profile'))

@section('content')
    @php($cardMissing = \App\Support\IdCardEligibility::teacherMissing($teacher))
    <div class="dashboard-heading">
        <div>
            <h1>{{ $teacher->user->name }}</h1>
            <p>{{ __('messages.teacher_profile') }} &middot; {{ $teacher->user->username }}</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @if($cardMissing)
                <button class="btn btn-outline-secondary" type="button" disabled><i class="bi bi-credit-card me-1"></i>{{ __('messages.generate_id_card') }}</button>
            @else
                <a class="btn btn-primary" href="{{ route('teachers.id-card', $teacher) }}"><i class="bi bi-credit-card me-1"></i>{{ __('messages.generate_id_card') }}</a>
            @endif
            <a class="btn btn-outline-primary" href="{{ route('teachers.edit', $teacher) }}"><i class="bi bi-pencil me-1"></i>{{ __('messages.edit') }}</a>
            <a class="btn btn-outline-secondary" href="{{ route('teachers.index') }}">{{ __('messages.back') }}</a>
        </div>
    </div>

    @if(session('teacher_credentials'))
        <div class="alert alert-success d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>{{ __('messages.temporary_password') }}: <strong>{{ session('teacher_credentials.password') }}</strong></div>
            <a class="btn btn-sm btn-outline-primary" href="{{ route('teachers.slip') }}">{{ __('messages.password_slip') }}</a>
        </div>
    @endif

    @if($cardMissing)
        <div class="dashboard-card mb-3">
            <div class="dashboard-card-head"><h2>{{ __('messages.card_missing') }}</h2></div>
            <ul class="mb-0 text-muted small">
                @foreach($cardMissing as $item)<li>{{ $item }}</li>@endforeach
            </ul>
        </div>
    @endif

    <div class="row g-3">
        <div class="col-lg-4">
            <div class="dashboard-card h-100">
                <div class="text-center mb-3" id="photo">
                    @if($teacher->photo_path)
                        <img class="profile-photo profile-photo--sm" src="{{ route('photos.teachers.show', $teacher) }}" alt="{{ $teacher->user->name }}">
                    @else
                        <span class="profile-photo profile-photo--sm profile-photo--empty"><i class="bi bi-person"></i></span>
                    @endif
                </div>

                <form method="POST" action="{{ route('teachers.photo', $teacher) }}" enctype="multipart/form-data" class="photo-upload">
                    @csrf
                    <label class="form-label" for="teacher-photo">{{ $teacher->photo_path ? __('messages.change_photo') : __('messages.upload_photo') }}</label>
                    <input class="visually-hidden" id="teacher-photo" name="photo"
                           type="file" accept="image/*"
                           data-photo-preview="#teacher-photo-preview">
                    <div class="photo-picker">
                        <button class="btn btn-outline-secondary btn-sm" type="button" data-photo-pick="#teacher-photo" data-capture="library"><i class="bi bi-image me-1"></i>{{ __('messages.choose_photo') }}</button>
                        <button class="btn btn-outline-secondary btn-sm" type="button" data-photo-pick="#teacher-photo" data-capture="camera"><i class="bi bi-camera me-1"></i>{{ __('messages.take_photo') }}</button>
                    </div>
                    @error('photo')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    <img id="teacher-photo-preview" class="profile-photo-preview" alt="{{ __('messages.photo_preview') }}" hidden>
                    <div class="form-text">{{ __('messages.photo_card_help') }}</div>
                    <button class="btn btn-outline-primary btn-sm mt-2" type="submit"><i class="bi bi-upload me-1"></i>{{ __('messages.save_photo') }}</button>
                </form>
                @if($teacher->photo_path)
                    <form method="POST" action="{{ route('teachers.photo.destroy', $teacher) }}" class="mt-2"
                          onsubmit="return confirm('{{ __('messages.remove_photo_confirm') }}')">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-outline-danger btn-sm" type="submit"><i class="bi bi-trash me-1"></i>{{ __('messages.remove_photo') }}</button>
                    </form>
                @endif
                <dl class="row mb-0 profile-details">
                    <dt class="col-5">{{ __('messages.teacher_id') }}</dt>
                    <dd class="col-7 text-end"><code>{{ $teacher->teacher_id ?: '-' }}</code></dd>
                    <dt class="col-5">{{ __('messages.teacher_username') }}</dt>
                    <dd class="col-7 text-end">{{ $teacher->user->username }}</dd>
                    <dt class="col-5">{{ __('messages.phone') }}</dt>
                    <dd class="col-7 text-end">{{ $teacher->phone ?: '-' }}</dd>
                    <dt class="col-5">{{ __('messages.email') }}</dt>
                    <dd class="col-7 text-end">{{ $teacher->user->email ?: '-' }}</dd>
                    <dt class="col-5">{{ __('messages.status') }}</dt>
                    <dd class="col-7 text-end">
                        <span class="badge {{ $teacher->status === 'active' ? 'bg-success' : 'bg-secondary' }}">
                            {{ $teacher->status === 'active' ? __('messages.active') : __('messages.inactive') }}
                        </span>
                    </dd>
                </dl>
                <div class="d-flex flex-wrap gap-2 mt-4">
                    <form method="POST" action="{{ route('teachers.reset-password', $teacher) }}" onsubmit="return confirm('{{ __('messages.reset_password_confirm') }}')">
                        @csrf
                        <button class="btn btn-outline-primary" type="submit"><i class="bi bi-key me-1"></i>{{ __('messages.reset_password') }}</button>
                    </form>
                    @if($teacher->status === 'active')
                        <form method="POST" action="{{ route('teachers.deactivate', $teacher) }}" onsubmit="return confirm('{{ __('messages.deactivate_confirm') }}')">
                            @csrf
                            <button class="btn btn-outline-danger" type="submit"><i class="bi bi-person-x me-1"></i>{{ __('messages.deactivate') }}</button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('teachers.reactivate', $teacher) }}">
                            @csrf
                            <button class="btn btn-outline-success" type="submit"><i class="bi bi-person-check me-1"></i>{{ __('messages.reactivate') }}</button>
                        </form>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="dashboard-card h-100">
                <div class="dashboard-card-head"><h2>{{ __('messages.classes_and_subjects') }}</h2></div>

                @if($teacher->classTeacherClasses->isEmpty() && $teacher->classSubjects->isEmpty())
                    <div class="empty-state">
                        <div class="empty-state-icon"><i class="bi bi-easel"></i></div>
                        <p class="text-muted mb-0">{{ __('messages.no_assignments_yet') }}</p>
                    </div>
                @else
                    @if($teacher->classTeacherClasses->isNotEmpty())
                        <h3 class="h6">{{ __('messages.class_teacher_of') }}</h3>
                        <ul class="list-group mb-3">
                            @foreach($teacher->classTeacherClasses as $class)
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <a href="{{ route('classes.show', $class) }}">{{ $class->name }}</a>
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    @if($teacher->classSubjects->isNotEmpty())
                        <h3 class="h6">{{ __('messages.subject_teacher_of') }}</h3>
                        <div class="table-responsive">
                            <table class="table table-sm data-table report-table mb-0">
                                <thead><tr><th>{{ __('messages.class_name') }}</th><th>{{ __('messages.subject') }}</th></tr></thead>
                                <tbody>
                                @foreach($teacher->classSubjects as $assignment)
                                    <tr>
                                        <td data-label="{{ __('messages.class_name') }}">{{ $assignment->schoolClass?->name }}</td>
                                        <td data-label="{{ __('messages.subject') }}">{{ $assignment->subject?->name }}</td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                @endif
            </div>
        </div>
    </div>
@endsection
