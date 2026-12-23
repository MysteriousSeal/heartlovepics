<div class="form-group">
    <label class="form-switch">
        <input
            type="checkbox"
            name="is_private"
            value="1"
            @checked(old('is_private', $image->is_private ?? false))
        >
        <span class="form-switch-track"></span>
        <span class="form-switch-text">
            <span class="form-switch-label">Private</span>
            <span class="form-switch-hint">Only you can see this on your profile. Hidden from the gallery, search, tags, and everyone else.</span>
        </span>
    </label>
    @error('is_private')
        <p class="form-error">{{ $message }}</p>
    @enderror
</div>
