@extends('layouts.app')

@section('title', 'Upload a document')

@push('head')
    <link rel="stylesheet" href="{{ asset('css/documents.css') }}">
@endpush

@section('content')
    <p><a href="{{ route('documents.index') }}">&larr; Back to documents</a></p>
    <h1 class="page-title">Upload a document</h1>

    @if ($errors->any())
        <div class="alert alert-error" role="alert">Please fix the errors below.</div>
    @endif

    {{-- enctype is required for file uploads --}}
    <form method="POST" action="{{ route('documents.store') }}" enctype="multipart/form-data" id="upload-form" class="doc-form">
        @csrf

        <div class="field">
            <label for="title">Title <span aria-hidden="true">*</span></label>
            <input type="text" id="title" name="title" value="{{ old('title') }}" required maxlength="150"
                   aria-describedby="title-error" @error('title') aria-invalid="true" @enderror>
            <p class="field-error" id="title-error">@error('title'){{ $message }}@enderror</p>
        </div>

        <div class="field">
            <label for="description">Description (optional)</label>
            <textarea id="description" name="description" rows="3" maxlength="500" aria-describedby="description-error">{{ old('description') }}</textarea>
            <p class="field-error" id="description-error">@error('description'){{ $message }}@enderror</p>
        </div>

        <div class="field">
            <label for="file">File <span aria-hidden="true">*</span></label>
            <input type="file" id="file" name="file" required
                   accept="{{ collect($allowed)->map(fn ($e) => '.'.$e)->implode(',') }}"
                   data-max-bytes="{{ $maxMb * 1024 * 1024 }}"
                   aria-describedby="file-hint file-chosen file-error" @error('file') aria-invalid="true" @enderror>
            <p class="hint" id="file-hint">
                Allowed: {{ strtoupper(implode(', ', $allowed)) }}. Maximum {{ $maxMb }} MB.
            </p>
            <p class="hint" id="file-chosen" aria-live="polite"></p>
            <p class="field-error" id="file-error">@error('file'){{ $message }}@enderror</p>
        </div>

        <div class="field-actions">
            <button type="submit" class="btn">Upload</button>
            <a href="{{ route('documents.index') }}" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
@endsection

@push('scripts')
    <script src="{{ asset('js/documents.js') }}" defer></script>
@endpush
