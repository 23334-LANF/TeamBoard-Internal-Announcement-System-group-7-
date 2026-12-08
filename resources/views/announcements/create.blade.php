@extends('layouts.app')

@section('title', 'Post a notice')

@push('head')
    <link rel="stylesheet" href="{{ asset('css/announcements.css') }}">
@endpush

@section('content')
    <p><a href="{{ route('announcements.index') }}">&larr; Back to notice board</a></p>
    <h1 class="page-title">Post a notice</h1>

    <form method="POST" action="{{ route('announcements.store') }}" id="announcement-form" class="nb-form" novalidate>
        @csrf
        @include('announcements._form')
        <div class="field-actions">
            <button type="submit" class="btn">Post notice</button>
            <a href="{{ route('announcements.index') }}" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
@endsection

@push('scripts')
    <script src="{{ asset('js/announcements.js') }}" defer></script>
@endpush
