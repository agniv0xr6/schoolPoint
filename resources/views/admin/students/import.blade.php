@extends('layouts.app')

@section('title', __('messages.import_students'))

@section('content')
    <div class="dashboard-heading">
        <div>
            <h1>{{ __('messages.import_students') }}</h1>
            <p>{{ __('messages.import_help') }}</p>
        </div>
        <a class="btn btn-outline-secondary" href="{{ route('students.index') }}">{{ __('messages.back') }}</a>
    </div>

    <div class="dashboard-card" style="max-width: 760px;">
        <div class="d-flex flex-wrap gap-2 mb-4">
            <a class="btn btn-outline-primary" href="{{ route('students.import.template') }}"><i class="bi bi-filetype-csv me-1"></i>{{ __('messages.download_template') }}</a>
            <a class="btn btn-outline-primary" href="{{ route('students.import.template.word') }}"><i class="bi bi-filetype-doc me-1"></i>{{ __('messages.download_word_template') }}</a>
            <a class="btn btn-outline-primary" href="{{ route('students.import.template.excel') }}"><i class="bi bi-filetype-xlsx me-1"></i>{{ __('messages.download_excel_template') }}</a>
        </div>

        <form method="POST" action="{{ route('students.import.preview') }}" enctype="multipart/form-data">
            @csrf

            <div class="mb-3">
                <label class="form-label" for="class_id">{{ __('messages.import_into_class') }}</label>
                <select class="form-select @error('class_id') is-invalid @enderror" id="class_id" name="class_id">
                    <option value="">{{ __('messages.import_use_file_class') }}</option>
                    @foreach($classes as $class)
                        <option value="{{ $class->id }}" @selected($selectedClass?->id === $class->id)>{{ $class->name }}</option>
                    @endforeach
                </select>
                <div class="form-text">{{ __('messages.import_class_help') }}</div>
                @error('class_id')<span class="invalid-feedback">{{ $message }}</span>@enderror
            </div>

            <div class="mb-3">
                <label class="form-label" for="file">{{ __('messages.choose_import_file') }}</label>
                <input class="form-control @error('file') is-invalid @enderror" id="file" name="file" type="file"
                       accept=".csv,.txt,.xlsx,.docx,text/csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.openxmlformats-officedocument.wordprocessingml.document" required>
                <div class="form-text">CSV, Excel (.xlsx) or Word (.docx) with a table. The first row must contain the column names.</div>
                @error('file')<span class="invalid-feedback">{{ $message }}</span>@enderror
            </div>

            <button class="btn btn-primary" type="submit">{{ __('messages.preview_import') }}</button>
        </form>
    </div>
@endsection
