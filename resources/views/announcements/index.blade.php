@extends('layouts.app')

@section('title', 'Notice board')

@push('head')
    <link rel="stylesheet" href="{{ asset('css/announcements.css') }}">
@endpush

@section('content')
    <div class="nb-header">
        <h1 class="page-title">Notice board</h1>
        <a href="{{ route('announcements.create') }}" class="btn">Post a notice</a>
    </div>

    <nav class="nb-filters" aria-label="Filter by category">
        <a href="{{ route('announcements.index') }}" @if (! $selectedCategory) aria-current="page" @endif>All</a>
        @foreach ($categories as $key => $label)
            <a href="{{ route('announcements.index', ['category' => $key]) }}" @if ($selectedCategory === $key) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>

    @forelse ($announcements as $announcement)
        <article @class(['nb-card', 'nb-pinned' => $announcement->is_pinned])>
            <header class="nb-card-head">
                <h2>
                    <a href="{{ route('announcements.show', $announcement) }}">{{ $announcement->title }}</a>
                </h2>
                <div class="nb-badges">
                    @if ($announcement->is_pinned)
                        <span class="badge nb-badge-pin">Pinned</span>
                    @endif
                    <span class="badge nb-badge-cat">{{ $announcement->categoryLabel() }}</span>
                </div>
            </header>
            <p class="nb-meta">
                By {{ $announcement->author?->name ?? 'Former employee' }} &middot;
                <time datetime="{{ $announcement->created_at->toIso8601String() }}">{{ $announcement->created_at->format('j M Y, H:i') }}</time>
                @if ($announcement->expires_at)
                    &middot; expires {{ $announcement->expires_at->format('j M Y') }}
                @endif
            </p>
            <p class="nb-excerpt">{{ Str::limit($announcement->body, 200) }}</p>
        </article>
    @empty
        <p class="empty">No notices yet. <a href="{{ route('announcements.create') }}">Post the first one.</a></p>
    @endforelse

    <nav class="pagination-wrap" aria-label="Notice pages">
        {{ $announcements->links() }}
    </nav>
@endsection
