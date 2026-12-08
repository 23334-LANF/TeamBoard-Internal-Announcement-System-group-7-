@extends('layouts.app')

@section('title', 'Edit '.$employee->name)

@push('head')
    <link rel="stylesheet" href="{{ asset('css/directory.css') }}">
@endpush

@section('content')
    <p><a href="{{ route('employees.show', $employee) }}">&larr; Back to profile</a></p>
    <h1 class="page-title">Edit {{ $employee->name }}</h1>

    @if ($errors->any())
        <div class="alert alert-error" role="alert">Please fix the errors below.</div>
    @endif

    <form method="POST" action="{{ route('employees.update', $employee) }}" id="employee-form" class="dir-form" novalidate>
        @csrf
        @method('PUT')

        <div class="field">
            <label for="name">Name <span aria-hidden="true">*</span></label>
            <input type="text" id="name" name="name" value="{{ old('name', $employee->name) }}" required maxlength="255"
                   aria-describedby="name-error" @error('name') aria-invalid="true" @enderror>
            <p class="field-error" id="name-error">@error('name'){{ $message }}@enderror</p>
        </div>

        <div class="field">
            <label for="job_title">Job title</label>
            <input type="text" id="job_title" name="job_title" value="{{ old('job_title', $employee->job_title) }}" maxlength="100"
                   aria-describedby="job_title-error" @error('job_title') aria-invalid="true" @enderror>
            <p class="field-error" id="job_title-error">@error('job_title'){{ $message }}@enderror</p>
        </div>

        <div class="field">
            <label for="department_id">Department</label>
            <select id="department_id" name="department_id" aria-describedby="department_id-error">
                <option value="">No department</option>
                @foreach ($departments as $department)
                    <option value="{{ $department->id }}" @selected(old('department_id', $employee->department_id) == $department->id)>{{ $department->name }}</option>
                @endforeach
            </select>
            <p class="field-error" id="department_id-error">@error('department_id'){{ $message }}@enderror</p>
        </div>

        <div class="field">
            <label for="phone">Phone</label>
            <input type="tel" id="phone" name="phone" value="{{ old('phone', $employee->phone) }}"
                   pattern="[0-9+\s()\-]{7,20}" aria-describedby="phone-hint phone-error" @error('phone') aria-invalid="true" @enderror>
            <p class="hint" id="phone-hint">Digits, spaces, +, - and brackets. 7 to 20 characters.</p>
            <p class="field-error" id="phone-error">@error('phone'){{ $message }}@enderror</p>
        </div>

        <div class="field">
            <label for="bio">Bio</label>
            <textarea id="bio" name="bio" rows="5" maxlength="1000" aria-describedby="bio-error">{{ old('bio', $employee->bio) }}</textarea>
            <p class="field-error" id="bio-error">@error('bio'){{ $message }}@enderror</p>
        </div>

        <div class="field-actions">
            <button type="submit" class="btn">Save changes</button>
            <a href="{{ route('employees.show', $employee) }}" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
@endsection

@push('scripts')
    <script src="{{ asset('js/directory.js') }}" defer></script>
@endpush
