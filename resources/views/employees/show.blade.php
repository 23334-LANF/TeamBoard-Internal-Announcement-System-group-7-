@extends('layouts.app')

@section('title', $employee->name)

@push('head')
    <link rel="stylesheet" href="{{ asset('css/directory.css') }}">
@endpush

@section('content')
    <p><a href="{{ route('employees.index') }}">&larr; Back to directory</a></p>

    <article class="profile-card">
        <div class="avatar" aria-hidden="true">{{ Str::of($employee->name)->explode(' ')->map(fn ($p) => Str::substr($p, 0, 1))->take(2)->implode('') }}</div>
        <div>
            <h1 class="page-title">{{ $employee->name }}</h1>
            <p class="muted">
                {{ $employee->job_title ?? 'No job title' }}
                @if ($employee->department)
                    &middot; {{ $employee->department->name }}
                @endif
            </p>

            <dl class="profile-details">
                <dt>Email</dt>
                <dd><a href="mailto:{{ $employee->email }}">{{ $employee->email }}</a></dd>
                <dt>Phone</dt>
                <dd>{{ $employee->phone ?? '—' }}</dd>
                <dt>Department</dt>
                <dd>{{ $employee->department?->name ?? '—' }}</dd>
            </dl>

            @if ($employee->bio)
                <h2>About</h2>
                {{-- e() escapes first, then nl2br adds line breaks, so this is safe --}}
                <p>{!! nl2br(e($employee->bio)) !!}</p>
            @endif

            @if (auth()->user()->isAdmin())
                <div class="admin-actions">
                    <a href="{{ route('employees.edit', $employee) }}" class="btn">Edit profile</a>
                    @unless (auth()->user()->is($employee))
                        <form method="POST" action="{{ route('employees.destroy', $employee) }}" class="js-confirm-delete" data-name="{{ $employee->name }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger">Delete</button>
                        </form>
                    @endunless
                </div>
            @endif
        </div>
    </article>
@endsection

@push('scripts')
    <script src="{{ asset('js/directory.js') }}" defer></script>
@endpush
