@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <h1 class="page-title">Welcome, {{ $user->name }}</h1>
    <p class="muted">
        You are logged in as {{ $user->isAdmin() ? 'an administrator' : 'an employee' }}.
    </p>

    <div class="card-grid">
        <section class="card" aria-labelledby="latest-notices">
            <h2 id="latest-notices">Latest notices</h2>
            @forelse ($announcements as $announcement)
                <article class="notice">
                    <h3>
                        <a href="{{ route('announcements.show', $announcement) }}">{{ $announcement->title }}</a>
                        @if ($announcement->is_pinned)
                            <span class="badge">Pinned</span>
                        @endif
                    </h3>
                    <p class="muted">
                        {{ $announcement->author?->name }} &middot;
                        <time datetime="{{ $announcement->created_at->toIso8601String() }}">{{ $announcement->created_at->diffForHumans() }}</time>
                    </p>
                </article>
            @empty
                <p>No notices yet.</p>
            @endforelse
            <p><a href="{{ route('announcements.index') }}">All notices &rarr;</a></p>
        </section>

        <section class="card" aria-labelledby="quick-links">
            <h2 id="quick-links">Quick links</h2>
            <ul class="link-list">
                <li><a href="{{ route('employees.index') }}">Staff directory</a></li>
                <li><a href="{{ route('documents.index') }}">Shared documents</a></li>
                <li><a href="{{ route('profile.edit') }}">My profile</a></li>
            </ul>
        </section>
    </div>
@endsection
