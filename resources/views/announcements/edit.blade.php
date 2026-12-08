@extends('layouts.app')

@section('title', 'Edit notice')

@push('head')
    <link rel="stylesheet" href="{{ asset('css/announcements.css') }}">
@endpush

@section('content')
    <p><a href="{{ route('announcements.show', $announcement) }}">&larr; Back to notice</a></p>
    <h1 class="page-title">Edit notice</h1>

    <form method="POST" action="{{ route('announcements.update', $announcement) }}" id="announcement-form" class="nb-form" novalidate>
        @csrf
        @method('PUT')
        @include('announcements._form')
        <div class="field-actions">
            <button type="submit" class="btn">Save changes</button>
            <a href="{{ route('announcements.show', $announcement) }}" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
@endsection

@push('scripts')
    <script src="{{ asset('js/announcements.js') }}" defer></script>
@endpush
