@extends('layouts.app')

@section('title', __('messages.student_profile'))

@section('content')
    @php($cardMissing = \App\Support\IdCardEligibility::studentMissing($student))
    <div class="dashboard-heading">
        <div>
            <h1>{{ $student->name }}</h1>
            <p>{{ $student->student_id }} &middot; {{ $student->schoolClass?->name ?? '-' }}</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @if($cardMissing)
                <button class="btn btn-outline-secondary" type="button" disabled><i class="bi bi-credit-card me-1"></i>{{ __('messages.generate_id_card') }}</button>
            @else
                <a class="btn btn-primary" href="{{ route('students.id-card', $student) }}"><i class="bi bi-credit-card me-1"></i>{{ __('messages.generate_id_card') }}</a>
            @endif
            <a class="btn btn-outline-primary" href="{{ route('students.edit', $student) }}"><i class="bi bi-pencil me-1"></i>{{ __('messages.edit') }}</a>
            <a class="btn btn-outline-primary" href="{{ route('students.move-class', $student) }}"><i class="bi bi-arrow-left-right me-1"></i>{{ __('messages.move_class') }}</a>
            <a class="btn btn-outline-secondary" href="{{ route('students.index') }}">{{ __('messages.back') }}</a>
        </div>
    </div>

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
                    @if($student->photo_path)
                        <img class="profile-photo" src="{{ route('photos.students.show', $student) }}" alt="{{ $student->name }}">
                    @else
                        <span class="profile-photo profile-photo--empty"><i class="bi bi-person"></i></span>
                    @endif
                </div>

                <div class="text-center mb-3">
                    <span class="badge {{ $student->status === 'active' ? 'bg-success' : ($student->status === 'graduated' ? 'bg-primary' : 'bg-secondary') }}">
                        {{ __('messages.'.$student->status) }}
                    </span>
                </div>

                <form method="POST" action="{{ route('students.photo', $student) }}" enctype="multipart/form-data" class="photo-upload">
                    @csrf
                    <label class="form-label" for="student-photo">{{ $student->photo_path ? __('messages.change_photo') : __('messages.upload_photo') }}</label>
                    <input class="visually-hidden" id="student-photo" name="photo"
                           type="file" accept="image/*"
                           data-photo-preview="#student-photo-preview">
                    <div class="photo-picker">
                        <button class="btn btn-outline-secondary btn-sm" type="button" data-photo-pick="#student-photo" data-capture="library"><i class="bi bi-image me-1"></i>{{ __('messages.choose_photo') }}</button>
                        <button class="btn btn-outline-secondary btn-sm" type="button" data-photo-pick="#student-photo" data-capture="camera"><i class="bi bi-camera me-1"></i>{{ __('messages.take_photo') }}</button>
                    </div>
                    @error('photo')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    <img id="student-photo-preview" class="profile-photo-preview" alt="{{ __('messages.photo_preview') }}" hidden>
                    <div class="form-text">{{ __('messages.photo_card_help') }}</div>
                    <button class="btn btn-outline-primary btn-sm mt-2" type="submit"><i class="bi bi-upload me-1"></i>{{ __('messages.save_photo') }}</button>
                </form>
                @if($student->photo_path)
                    <form method="POST" action="{{ route('students.photo.destroy', $student) }}" class="mt-2"
                          onsubmit="return confirm('{{ __('messages.remove_photo_confirm') }}')">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-outline-danger btn-sm" type="submit"><i class="bi bi-trash me-1"></i>{{ __('messages.remove_photo') }}</button>
                    </form>
                @endif
                <dl class="row mb-0 profile-details">
                    <dt class="col-5">{{ __('messages.student_id') }}</dt>
                    <dd class="col-7 text-end"><code>{{ $student->student_id }}</code></dd>
                    <dt class="col-5">{{ __('messages.class') }}</dt>
                    <dd class="col-7 text-end">{{ $student->schoolClass?->name ?? '-' }}</dd>
                    <dt class="col-5">{{ __('messages.admission_number') }}</dt>
                    <dd class="col-7 text-end">{{ $student->admission_number ?: '-' }}</dd>
                    <dt class="col-5">{{ __('messages.admission_date') }}</dt>
                    <dd class="col-7 text-end">{{ $student->admission_date?->format('j M Y') ?? '-' }}</dd>
                    <dt class="col-5">{{ __('messages.old_admission_number') }}</dt>
                    <dd class="col-7 text-end">{{ $student->old_number ?: '-' }}</dd>
                </dl>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="dashboard-card mb-3">
                <div class="dashboard-card-head"><h2>{{ __('messages.guardian_details') }}</h2></div>
                <dl class="row mb-0 profile-details">
                    <dt class="col-5">{{ __('messages.guardian_name') }}</dt>
                    <dd class="col-7 text-end">{{ $student->guardian_name }}</dd>
                    <dt class="col-5">{{ __('messages.guardian_phone') }}</dt>
                    <dd class="col-7 text-end">{{ $student->guardian_phone }}</dd>
                    <dt class="col-5">{{ __('messages.student_gender') }}</dt>
                    <dd class="col-7 text-end">{{ $student->gender ?: '-' }}</dd>
                    <dt class="col-5">{{ __('messages.date_of_birth') }}</dt>
                    <dd class="col-7 text-end">{{ $student->date_of_birth?->format('j M Y') ?? '-' }}</dd>
                    <dt class="col-5">{{ __('messages.address') }}</dt>
                    <dd class="col-7 text-end">{{ $student->address ?: '-' }}</dd>
                </dl>
            </div>

            <div class="dashboard-card">
                <div class="dashboard-card-head"><h2>{{ __('messages.change_status') }}</h2></div>
                <form method="POST" action="{{ route('students.status', $student) }}" class="row g-2 align-items-end">
                    @csrf
                    <div class="col-md-8">
                        <label class="form-label" for="status">{{ __('messages.student_status') }}</label>
                        <select class="form-select" id="status" name="status">
                            <option value="active" @selected($student->status === 'active')>{{ __('messages.active') }}</option>
                            <option value="graduated" @selected($student->status === 'graduated')>{{ __('messages.graduated') }}</option>
                            <option value="left" @selected($student->status === 'left')>{{ __('messages.left') }}</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <button class="btn btn-outline-primary w-100" type="submit">{{ __('messages.change_status') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
