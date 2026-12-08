@extends('layouts.app')

@section('title', 'Documents')

@push('head')
    <link rel="stylesheet" href="{{ asset('css/documents.css') }}">
@endpush

@section('content')
    <div class="doc-header">
        <h1 class="page-title">Shared documents</h1>
        <a href="{{ route('documents.create') }}" class="btn">Upload a document</a>
    </div>

    <form method="GET" action="{{ route('documents.index') }}" class="doc-search" role="search">
        <div class="field">
            <label for="q">Search by title</label>
            <input type="search" id="q" name="q" value="{{ $q }}" maxlength="100">
        </div>
        <div class="field-actions">
            <button type="submit" class="btn">Search</button>
            @if ($q !== '')
                <a href="{{ route('documents.index') }}" class="btn btn-secondary">Clear</a>
            @endif
        </div>
    </form>

    @if ($documents->isEmpty())
        <p class="empty">
            @if ($q !== '') No documents match "{{ $q }}". @else No documents yet. @endif
            <a href="{{ route('documents.create') }}">Upload one.</a>
        </p>
    @else
        <div class="table-wrap">
            <table class="doc-table">
                <caption class="visually-hidden">Shared documents, page {{ $documents->currentPage() }} of {{ $documents->lastPage() }}</caption>
                <thead>
                    <tr>
                        <th scope="col">Title</th>
                        <th scope="col">Uploaded by</th>
                        <th scope="col">Date</th>
                        <th scope="col">Size</th>
                        <th scope="col"><span class="visually-hidden">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($documents as $document)
                        <tr>
                            <td>
                                <span class="doc-type" aria-hidden="true">{{ $document->extension() }}</span>
                                <strong>{{ $document->title }}</strong>
                                @if ($document->description)
                                    <br><span class="muted">{{ $document->description }}</span>
                                @endif
                                <br><span class="doc-filename">{{ $document->original_name }}</span>
                            </td>
                            <td>{{ $document->uploader?->name ?? 'Former employee' }}</td>
                            <td><time datetime="{{ $document->created_at->toIso8601String() }}">{{ $document->created_at->format('j M Y') }}</time></td>
                            <td>{{ $document->readableSize() }}</td>
                            <td class="doc-actions">
                                <a href="{{ route('documents.download', $document) }}" class="btn btn-small">
                                    Download<span class="visually-hidden"> {{ $document->title }}</span>
                                </a>
                                @can('delete', $document)
                                    <form method="POST" action="{{ route('documents.destroy', $document) }}" class="js-confirm-delete" data-title="{{ $document->title }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-small btn-danger">
                                            Delete<span class="visually-hidden"> {{ $document->title }}</span>
                                        </button>
                                    </form>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <nav class="pagination-wrap" aria-label="Document pages">
            {{ $documents->links() }}
        </nav>
    @endif
@endsection

@push('scripts')
    <script src="{{ asset('js/documents.js') }}" defer></script>
@endpush
