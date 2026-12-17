{{-- Password input with a show/hide button (public/js/password-toggle.js). --}}
<div class="password-field">
    <input
        type="password"
        id="{{ $id }}"
        name="{{ $name ?? $id }}"
        class="form-control"
        required
        autocomplete="{{ $autocomplete }}"
        @isset($describedBy) aria-describedby="{{ $describedBy }}" @endisset
        @error($name ?? $id) aria-invalid="true" @enderror
    >
    <button type="button" class="password-toggle" data-password-toggle="{{ $id }}" aria-pressed="false" aria-label="Show password">
        <svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z" fill="none" stroke="currentColor" stroke-width="1.8"/><circle cx="12" cy="12" r="3" fill="none" stroke="currentColor" stroke-width="1.8"/></svg>
        <span class="password-toggle-text">Show</span>
    </button>
</div>
