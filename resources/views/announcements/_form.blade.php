{{-- Shared by create.blade.php and edit.blade.php --}}
@if ($errors->any())
    <div class="alert alert-error" role="alert">Please fix the errors below.</div>
@endif

<div class="field">
    <label for="title">Title <span aria-hidden="true">*</span></label>
    <input type="text" id="title" name="title" value="{{ old('title', $announcement->title) }}" required maxlength="150"
           aria-describedby="title-error" @error('title') aria-invalid="true" @enderror>
    <p class="field-error" id="title-error">@error('title'){{ $message }}@enderror</p>
</div>

<div class="field">
    <label for="body">Message <span aria-hidden="true">*</span></label>
    <textarea id="body" name="body" rows="8" required maxlength="5000"
              aria-describedby="body-count body-error" @error('body') aria-invalid="true" @enderror>{{ old('body', $announcement->body) }}</textarea>
    <p class="hint" id="body-count" aria-live="polite">0 / 5000 characters</p>
    <p class="field-error" id="body-error">@error('body'){{ $message }}@enderror</p>
</div>

<div class="field-row">
    <div class="field">
        <label for="category">Category</label>
        <select id="category" name="category" aria-describedby="category-error">
            @foreach ($categories as $key => $label)
                <option value="{{ $key }}" @selected(old('category', $announcement->category) === $key)>{{ $label }}</option>
            @endforeach
        </select>
        <p class="field-error" id="category-error">@error('category'){{ $message }}@enderror</p>
    </div>

    <div class="field">
        <label for="expires_at">Expires on (optional)</label>
        <input type="datetime-local" id="expires_at" name="expires_at"
               value="{{ old('expires_at', $announcement->expires_at?->format('Y-m-d\TH:i')) }}"
               aria-describedby="expires-hint expires_at-error" @error('expires_at') aria-invalid="true" @enderror>
        <p class="hint" id="expires-hint">The notice disappears from the board after this time.</p>
        <p class="field-error" id="expires_at-error">@error('expires_at'){{ $message }}@enderror</p>
    </div>
</div>
