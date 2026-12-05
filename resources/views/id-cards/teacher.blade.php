@extends('layouts.print')

@section('title', __('messages.id_card').' '.$teacher->teacher_id)

@push('styles')
<style>
    @page { size: 54mm 85.6mm; margin: 0; }
    body { margin: 0; background: #fff; }
    main.container { max-width: none; padding: 0 !important; }
    .screen-only { padding: 16px; }
    .id-card-preview { display: flex; flex-wrap: wrap; align-items: flex-start; justify-content: center; gap: 20px; padding: 0 16px 16px; }
    .card-expiry-field { width: 180px; }
    @media print {
        .screen-only { display: none !important; }
        .id-card-preview { display: block; padding: 0; }
        .id-card + .id-card { break-before: page; page-break-before: always; }
    }
</style>
@endpush

@section('content')
    <div class="screen-only d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
        <div>
            <h1 class="h5 mb-1">{{ __('messages.id_card') }} &middot; {{ $teacher->user->name }}</h1>
            <p class="text-muted small mb-0">{{ __('messages.card_print_help') }}</p>
        </div>
        <div class="d-flex flex-wrap align-items-end gap-3">
            <div class="card-expiry-field">
                <label class="form-label small mb-1" for="card-expiry">{{ __('messages.card_valid_until') }}</label>
                <input class="form-control form-control-sm" id="card-expiry" type="date" value="{{ $expiryIso }}">
            </div>
            <a class="btn btn-outline-secondary text-nowrap" href="{{ route('teachers.show', $teacher) }}#photo"><i class="bi bi-camera me-1"></i>{{ __('messages.change_photo') }}</a>
            <button class="btn btn-primary text-nowrap" type="button" onclick="window.print()"><i class="bi bi-printer me-1"></i>{{ __('messages.print') }}</button>
        </div>
    </div>

    <div class="id-card-preview">
        @include('id-cards.partials.teacher-front')
        @include('id-cards.partials.teacher-back')
    </div>

    <script>
        (function () {
            var input = document.getElementById('card-expiry');
            if (!input) return;
            var label = @json(__('messages.card_expires', ['date' => '__DATE__']));
            input.addEventListener('input', function () {
                if (!input.value) return;
                var date = new Date(input.value + 'T00:00:00');
                var text = date.toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' });
                document.querySelectorAll('.id-card-expiry').forEach(function (element) {
                    element.dataset.expires = text;
                    element.textContent = label.replace('__DATE__', text);
                });
            });
        })();
    </script>
@endsection
