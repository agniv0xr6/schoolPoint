@props(['period'])

@php
    $ranges = [
        'today' => 'range_today',
        'this_week' => 'range_this_week',
        'this_month' => 'range_this_month',
        'this_year' => 'range_this_year',
        'custom' => 'range_custom',
    ];
    $isCustom = old('range', $period->range) === 'custom';
@endphp

<div class="report-filter">
    <div class="report-filter-group">
        <span class="form-label mb-0">{{ __('messages.range') }}</span>
        <div class="report-segmented" role="group" aria-label="{{ __('messages.range') }}">
            @foreach($ranges as $value => $label)
                <input class="btn-check" type="radio" name="range" id="report_range_{{ $value }}"
                       value="{{ $value }}" @checked(old('range', $period->range) === $value)>
                <label class="btn" for="report_range_{{ $value }}">{{ __('messages.'.$label) }}</label>
            @endforeach
        </div>
    </div>

    <div class="report-custom-dates" id="report_custom_dates" @if(! $isCustom) hidden @endif>
        <div>
            <label class="form-label" for="report_start_date">{{ __('messages.from') }}</label>
            <input class="form-control @error('start_date') is-invalid @enderror" id="report_start_date" name="start_date"
                   type="date" value="{{ old('start_date', $period->startDate()) }}" @disabled(! $isCustom)>
            @error('start_date')<span class="invalid-feedback">{{ $message }}</span>@enderror
        </div>
        <div>
            <label class="form-label" for="report_end_date">{{ __('messages.to') }}</label>
            <input class="form-control @error('end_date') is-invalid @enderror" id="report_end_date" name="end_date"
                   type="date" value="{{ old('end_date', $period->endDate()) }}" @disabled(! $isCustom)>
            @error('end_date')<span class="invalid-feedback">{{ $message }}</span>@enderror
        </div>
    </div>

    <button class="btn btn-primary" type="submit">{{ __('messages.apply') }}</button>
</div>

@push('scripts')
<script>
    (function () {
        const start = document.getElementById('report_start_date');
        const end = document.getElementById('report_end_date');
        const custom = document.getElementById('report_custom_dates');
        const inputs = document.querySelectorAll('.report-segmented input[type="radio"]');

        if (!start || !end || !custom || inputs.length === 0) return;

        const sync = (submit) => {
            const selected = document.querySelector('.report-segmented input[type="radio"]:checked');
            const isCustom = selected && selected.value === 'custom';
            start.disabled = !isCustom;
            end.disabled = !isCustom;
            custom.hidden = !isCustom;

            if (submit && selected && !isCustom) {
                selected.form.requestSubmit();
            }
        };

        inputs.forEach((input) => input.addEventListener('change', () => sync(true)));
        sync(false);
    })();
</script>
@endpush
