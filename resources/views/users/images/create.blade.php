@extends('layouts.app')

@section('title', 'New post — HeartLovePics')

@section('content')
    <header class="upload-page-header">
        <h1 class="upload-page-title">New post</h1>
        <p class="upload-page-intro">Share images, a comic or a video. Publish it now, or save a draft and finish it later.</p>
    </header>

    @include('partials.flash')

    <div
        class="upload-progress-modal hidden"
        id="upload-progress"
        role="dialog"
        aria-modal="true"
        aria-labelledby="upload-progress-label"
    >
        <div class="upload-progress-backdrop"></div>
        <div class="upload-progress-panel">
            <p class="upload-progress-label" id="upload-progress-label">Preparing upload…</p>
            <progress class="upload-progress-bar" id="upload-progress-bar" max="100" value="0"></progress>
            <p class="upload-progress-hint">Don't close this tab while your images upload.</p>
        </div>
    </div>

    <form
        method="POST"
        action="{{ route('profile.images.store') }}"
        enctype="multipart/form-data"
        class="upload-layout"
        id="upload-form"
        data-ajax-upload="1"
        data-server-max-bytes="{{ \App\Support\ServerUploadLimit::bytes() }}"
    >
        @csrf

        <div class="upload-main">
            @include('partials.image-form', ['userUpload' => true])
        </div>

        <div class="upload-side">
            @include('partials.admin-image-preview')

            <section class="upload-publish" aria-labelledby="upload-publish-title">
                <h2 class="upload-publish-title" id="upload-publish-title">Ready to post?</h2>
                <ul class="upload-checklist" id="upload-checklist">
                    <li data-check="files" data-required="1"><span class="upload-check-mark" aria-hidden="true"></span><span>Images or a video</span><span class="upload-check-state">Required</span></li>
                    <li data-check="title" data-required="1"><span class="upload-check-mark" aria-hidden="true"></span><span>A title</span><span class="upload-check-state">Required</span></li>
                    <li data-check="tags"><span class="upload-check-mark" aria-hidden="true"></span><span>Tags</span><span class="upload-check-state">Optional</span></li>
                    <li data-check="alt"><span class="upload-check-mark" aria-hidden="true"></span><span>Alt text</span><span class="upload-check-state">Optional</span></li>
                    <li data-check="rating" class="is-done"><span class="upload-check-mark" aria-hidden="true"></span><span>Rating</span><span class="upload-check-state" id="upload-check-rating">SFW</span></li>
                </ul>

                <div class="upload-publish-actions">
                    <button type="submit" name="publish_action" value="publish" class="btn btn-primary" id="upload-publish-button">Publish</button>
                    <button type="submit" name="publish_action" value="draft" class="btn btn-secondary">Save draft</button>
                </div>
                <p class="upload-publish-note"><kbd>Ctrl</kbd> + <kbd>Enter</kbd> publishes · <a href="{{ route('home') }}">Cancel</a></p>
            </section>
        </div>
    </form>
@endsection

@push('meta')
    <link rel="stylesheet" href="{{ asset('css/vendor/quill.snow.css') }}?v={{ filemtime(public_path('css/vendor/quill.snow.css')) }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/vendor/quill.js') }}?v={{ filemtime(public_path('js/vendor/quill.js')) }}"></script>
    <script src="{{ asset('js/description-editor.js') }}?v={{ filemtime(public_path('js/description-editor.js')) }}" defer></script>
    <script src="{{ asset('js/admin-image-form.js') }}?v={{ filemtime(public_path('js/admin-image-form.js')) }}" defer></script>
    <script src="{{ asset('js/admin-image-field-limits.js') }}?v={{ filemtime(public_path('js/admin-image-field-limits.js')) }}" defer></script>
    <script src="{{ asset('js/admin-image-tags.js') }}?v={{ filemtime(public_path('js/admin-image-tags.js')) }}" defer></script>
    <script src="{{ asset('js/additional-images.js') }}?v={{ filemtime(public_path('js/additional-images.js')) }}" defer></script>
    <script src="{{ asset('js/image-upload.js') }}?v={{ filemtime(public_path('js/image-upload.js')) }}" defer></script>
    <script src="{{ asset('js/upload-page.js') }}?v={{ filemtime(public_path('js/upload-page.js')) }}" defer></script>
@endpush