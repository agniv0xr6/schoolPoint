@extends('layouts.app')

@section('title', __('messages.settings'))

@section('content')
    <div class="dashboard-heading">
        <div>
            <h1>{{ __('messages.settings') }}</h1>
            <p>{{ __('messages.school_identity_help') }}</p>
        </div>
    </div>

    <form method="POST" action="{{ route('settings.update') }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <div class="row g-3">
            <div class="col-lg-6">
                <div class="dashboard-card h-100">
                    <div class="dashboard-card-head"><h2>{{ __('messages.school_identity') }}</h2></div>

                    <div class="mb-3">
                        <label class="form-label" for="school_name">{{ __('messages.school_name') }}</label>
                        <input class="form-control @error('school_name') is-invalid @enderror" id="school_name"
                               name="school_name" value="{{ old('school_name', $settings['school_name'] ?? '') }}" required>
                        @error('school_name')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="school_phone">{{ __('messages.school_phone') }}</label>
                        <input class="form-control @error('school_phone') is-invalid @enderror" id="school_phone"
                               name="school_phone" value="{{ old('school_phone', $settings['school_phone'] ?? '') }}">
                        <div class="form-text">{{ __('messages.school_contact_help') }}</div>
                        @error('school_phone')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="school_address">{{ __('messages.school_address') }}</label>
                        <textarea class="form-control @error('school_address') is-invalid @enderror" id="school_address"
                                  name="school_address" rows="2">{{ old('school_address', $settings['school_address'] ?? '') }}</textarea>
                        @error('school_address')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="logo">{{ __('messages.school_logo') }}</label>
                        @if(!empty($settings['school_logo_path']))
                            <div class="mb-2">
                                <img src="{{ asset('storage/'.$settings['school_logo_path']) }}" alt="{{ __('messages.school_logo') }}" style="max-height: 64px; max-width: 180px; object-fit: contain;">
                            </div>
                        @else
                            <p class="text-muted small">{{ __('messages.no_logo') }}</p>
                        @endif
                        <input class="form-control @error('logo') is-invalid @enderror" id="logo" name="logo" type="file" accept="image/*">
                        <div class="form-text">{{ __('messages.logo_help') }}</div>
                        @error('logo')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="dashboard-card h-100">
                    <div class="dashboard-card-head"><h2>{{ __('messages.numbering') }}</h2></div>

                    <div class="mb-3">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                            <label class="form-label mb-0" for="student_id_prefix">{{ __('messages.student_id_prefix') }}</label>
                            <button class="btn btn-link btn-sm p-0" type="button" id="use-school-prefix">{{ __('messages.use_school_initials') }}</button>
                        </div>
                        <input class="form-control mt-1 @error('student_id_prefix') is-invalid @enderror" id="student_id_prefix"
                               name="student_id_prefix" value="{{ old('student_id_prefix', $settings['student_id_prefix'] ?? '') }}"
                               placeholder="{{ \App\Support\IdPrefix::fromSchoolName($settings['school_name'] ?? config('app.name')) }}">
                        <div class="form-text">{{ __('messages.student_id_prefix_help') }}</div>
                        @error('student_id_prefix')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="receipt_prefix">{{ __('messages.receipt_prefix') }}</label>
                        <input class="form-control @error('receipt_prefix') is-invalid @enderror" id="receipt_prefix"
                               name="receipt_prefix" value="{{ old('receipt_prefix', $settings['receipt_prefix'] ?? 'RCPT') }}" required>
                        <div class="form-text">{{ __('messages.receipt_prefix_help') }}</div>
                        @error('receipt_prefix')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="id_card_valid_until">{{ __('messages.card_valid_until') }}</label>
                        <input class="form-control @error('id_card_valid_until') is-invalid @enderror" id="id_card_valid_until"
                               name="id_card_valid_until" type="date" value="{{ old('id_card_valid_until', $settings['id_card_valid_until'] ?? '') }}">
                        <div class="form-text">{{ __('messages.card_valid_until_help') }}</div>
                        @error('id_card_valid_until')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="dashboard-card h-100">
                    <div class="dashboard-card-head"><h2>{{ __('messages.currency') }}</h2></div>
                    <select class="form-select" id="currency" name="currency" required>
                        @foreach(['USD', 'KES', 'UGX', 'EUR', 'SOS', 'ETB', 'TZS'] as $currency)
                            <option value="{{ $currency }}" @selected(old('currency', $settings['currency'] ?? 'USD') === $currency)>{{ $currency }}</option>
                        @endforeach
                    </select>
                    <div class="form-text">{{ __('messages.currency_help') }}</div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="dashboard-card h-100">
                    <div class="dashboard-card-head"><h2>{{ __('messages.regional') }}</h2></div>
                    <label class="form-label" for="timezone">{{ __('messages.timezone') }}</label>
                    <input class="form-control @error('timezone') is-invalid @enderror" id="timezone"
                           name="timezone" value="{{ old('timezone', $settings['timezone'] ?? 'Africa/Mogadishu') }}" required>
                    <div class="form-text">{{ __('messages.regional_help') }}</div>
                    @error('timezone')<span class="invalid-feedback">{{ $message }}</span>@enderror
                </div>
            </div>

            <div class="col-12">
                <div class="dashboard-card">
                    <div class="dashboard-card-head"><h2>{{ __('messages.school_days') }}</h2></div>
                    <p class="text-muted small">{{ __('messages.school_days_help') }}</p>

                    <div class="mb-3">
                        <label class="form-label" for="week_preset">{{ __('messages.school_week_preset') }}</label>
                        <select class="form-select" id="week_preset">
                            <option value="custom">{{ __('messages.preset_custom') }}</option>
                            <option value="somalia">{{ __('messages.preset_somalia') }}</option>
                            <option value="kenya">{{ __('messages.preset_kenya') }}</option>
                        </select>
                        <div class="form-text">{{ __('messages.school_week_preset_help') }}</div>
                    </div>

                    <div class="d-flex flex-wrap gap-3" id="school-day-checkboxes">
                        @foreach([1 => 'monday', 2 => 'tuesday', 3 => 'wednesday', 4 => 'thursday', 5 => 'friday', 6 => 'saturday', 7 => 'sunday'] as $day => $key)
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="school_days[]" id="school_day_{{ $day }}" value="{{ $day }}" {{ in_array($day, old('school_days', $schoolDays), true) ? 'checked' : '' }}>
                                <label class="form-check-label" for="school_day_{{ $day }}">{{ __('messages.'.$key) }}</label>
                            </div>
                        @endforeach
                    </div>
                    @error('school_days')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
                </div>
            </div>

            <div class="col-12">
                <button class="btn btn-primary" type="submit">{{ __('messages.save_settings') }}</button>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
<script>
    (function () {
        const preset = document.getElementById('week_preset');
        const checkboxes = Array.from(document.querySelectorAll('input[name="school_days[]"]'));

        if (!preset || checkboxes.length === 0) return;

        const presets = {
            somalia: [6, 7, 1, 2, 3, 4],
            kenya: [1, 2, 3, 4, 5],
        };

        const selected = checkboxes
            .filter((box) => box.checked)
            .map((box) => Number(box.value))
            .sort((a, b) => a - b)
            .join(',');

        if (selected === '1,2,3,4,5') {
            preset.value = 'kenya';
        } else if (selected === '1,2,3,4,6,7') {
            preset.value = 'somalia';
        } else {
            preset.value = 'custom';
        }

        preset.addEventListener('change', function () {
            const days = presets[preset.value];

            if (!days) return;

            checkboxes.forEach((box) => {
                box.checked = days.includes(Number(box.value));
            });
        });

        checkboxes.forEach((box) => {
            box.addEventListener('change', function () {
                preset.value = 'custom';
            });
        });
    })();
</script>

<script>
    (function () {
        const schoolName = document.getElementById('school_name');
        const prefix = document.getElementById('student_id_prefix');
        const button = document.getElementById('use-school-prefix');

        if (!schoolName || !prefix || !button) return;

        button.addEventListener('click', function () {
            const spaced = schoolName.value.replace(/([a-z0-9])([A-Z])/g, '$1 $2');
            const words = spaced.split(/[^A-Za-z0-9]+/).filter(Boolean);
            const value = words.length > 1
                ? words.map((word) => word.charAt(0)).join('')
                : (words[0] || 'SP').slice(0, 2);

            prefix.value = value.toUpperCase().replace(/[^A-Z0-9]/g, '').slice(0, 5) || 'SP';
            prefix.focus();
        });
    })();
</script>
@endpush
