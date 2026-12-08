@extends('layouts.app')

@section('title', $announcement->title)

@push('head')
    <link rel="stylesheet" href="{{ asset('css/announcements.css') }}">
@endpush

@section('content')
    <p><a href="{{ route('announcements.index') }}">&larr; Back to notice board</a></p>

    <article @class(['nb-card', 'nb-full', 'nb-pinned' => $announcement->is_pinned])>
        <header class="nb-card-head">
            <h1 class="page-title">{{ $announcement->title }}</h1>
            <div class="nb-badges">
                <span class="badge nb-badge-pin" id="pin-badge" @unless ($announcement->is_pinned) hidden @endunless>Pinned</span>
                <span class="badge nb-badge-cat">{{ $announcement->categoryLabel() }}</span>
                @if ($announcement->isExpired())
                    <span class="badge nb-badge-expired">Expired</span>
                @endif
            </div>
        </header>
        <p class="nb-meta">
            By {{ $announcement->author?->name ?? 'Former employee' }} &middot;
            <time datetime="{{ $announcement->created_at->toIso8601String() }}">{{ $announcement->created_at->format('j M Y, H:i') }}</time>
            @if ($announcement->updated_at->gt($announcement->created_at))
                &middot; edited {{ $announcement->updated_at->diffForHumans() }}
            @endif
            @if ($announcement->expires_at)
                &middot; expires {{ $announcement->expires_at->format('j M Y, H:i') }}
            @endif
        </p>

        {{-- e() escapes first, then nl2br adds line breaks, so this is safe --}}
        <div class="nb-body"><p>{!! nl2br(e($announcement->body)) !!}</p></div>

        <div class="nb-actions">
            @can('update', $announcement)
                <a href="{{ route('announcements.edit', $announcement) }}" class="btn btn-secondary">Edit</a>
            @endcan

            @can('pin', $announcement)
                <form method="POST" action="{{ route('announcements.pin', $announcement) }}" class="js-pin-form">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="btn btn-secondary" aria-pressed="{{ $announcement->is_pinned ? 'true' : 'false' }}">
                        {{ $announcement->is_pinned ? 'Unpin' : 'Pin to top' }}
                    </button>
                </form>
            @endcan

            @can('delete', $announcement)
                <form method="POST" action="{{ route('announcements.destroy', $announcement) }}" class="js-confirm-delete">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger">Delete</button>
                </form>
            @endcan
        </div>
        <p class="nb-live" role="status" aria-live="polite" id="pin-status"></p>
    </article>
@endsection

@push('scripts')
    <script src="{{ asset('js/announcements.js') }}" defer></script>
@endpush
