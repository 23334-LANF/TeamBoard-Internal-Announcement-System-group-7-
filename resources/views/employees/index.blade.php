@extends('layouts.app')

@section('title', 'Staff directory')

@push('head')
    <link rel="stylesheet" href="{{ asset('css/directory.css') }}">
@endpush

@section('content')
    <h1 class="page-title">Staff directory</h1>
    <p class="muted">{{ $employees->total() }} {{ Str::plural('person', $employees->total()) }} found.</p>

    {{-- Server-side search: GET form, so no CSRF token is needed --}}
    <form method="GET" action="{{ route('employees.index') }}" class="dir-search" role="search">
        <div class="field">
            <label for="q">Name or job title</label>
            <input type="search" id="q" name="q" value="{{ $q }}" maxlength="100" placeholder="e.g. Smith">
        </div>
        <div class="field">
            <label for="department">Department</label>
            <select id="department" name="department">
                <option value="">All departments</option>
                @foreach ($departments as $department)
                    <option value="{{ $department->id }}" @selected($selectedDepartment == $department->id)>{{ $department->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="field field-actions">
            <button type="submit" class="btn">Search</button>
            @if ($q !== '' || $selectedDepartment)
                <a href="{{ route('employees.index') }}" class="btn btn-secondary">Clear</a>
            @endif
        </div>
    </form>

    @if ($employees->isEmpty())
        <p class="empty">No staff match your search.</p>
    @else
        {{-- Client-side quick filter for the rows on this page --}}
        <div class="field quick-filter">
            <label for="filter">Quick filter this page</label>
            <input type="text" id="filter" autocomplete="off" aria-controls="staff-table">
        </div>

        <div class="table-wrap">
            <table id="staff-table" class="dir-table">
                <caption class="visually-hidden">Staff, page {{ $employees->currentPage() }} of {{ $employees->lastPage() }}</caption>
                <thead>
                    <tr>
                        <th scope="col">Name</th>
                        <th scope="col">Job title</th>
                        <th scope="col">Department</th>
                        <th scope="col">Email</th>
                        <th scope="col">Phone</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($employees as $employee)
                        <tr>
                            <td><a href="{{ route('employees.show', $employee) }}">{{ $employee->name }}</a></td>
                            <td>{{ $employee->job_title ?? '—' }}</td>
                            <td>{{ $employee->department?->name ?? '—' }}</td>
                            <td><a href="mailto:{{ $employee->email }}">{{ $employee->email }}</a></td>
                            <td>{{ $employee->phone ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p id="filter-empty" class="empty" hidden>No rows on this page match the quick filter.</p>

        <nav class="pagination-wrap" aria-label="Directory pages">
            {{ $employees->links() }}
        </nav>
    @endif
@endsection

@push('scripts')
    <script src="{{ asset('js/directory.js') }}" defer></script>
@endpush
