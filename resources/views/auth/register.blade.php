@extends('layouts.app')

@section('title', 'Create an account — HeartLovePics')
@section('robots', 'noindex, follow')

@section('content')
    <div class="auth-split">
        @include('partials.auth-showcase', [
            'heading' => 'Join the collection.',
            'lead' => 'A free account, no email needed. Just a username and a password.',
            'points' => [
                'Like and bookmark posts to find them again',
                'Follow artists and members you enjoy',
                'Share your own work and keep a journal',
            ],
        ])

        <section class="auth-panel" aria-labelledby="auth-title">
            <header class="auth-panel-head">
                <h1 class="auth-panel-title" id="auth-title">Create an account</h1>
                <p class="auth-panel-lead">It takes a few seconds.</p>
            </header>

            @include('partials.flash', ['hideFieldErrors' => true])

            <form method="POST" action="{{ route('register.submit') }}" class="auth-panel-form" novalidate>
                @csrf

                <div class="form-group">
                    <label for="username">Username</label>
                    <div class="username-input-row">
                        <input
                            type="text"
                            id="username"
                            name="username"
                            class="form-control"
                            value="{{ old('username') }}"
                            required
                            autofocus
                            autocomplete="username"
                            autocapitalize="none"
                            spellcheck="false"
                            minlength="3"
                            maxlength="30"
                            data-check-url="{{ route('register.check-username') }}"
                            aria-describedby="username-hint username-availability"
                            @error('username') aria-invalid="true" @enderror
                        >
                        <button
                            type="button"
                            id="generate-username-btn"
                            class="btn btn-secondary auth-generate-btn"
                            data-suggest-url="{{ route('register.suggest-username') }}"
                        >
                            <svg viewBox="0 0 16 16" width="14" height="14" aria-hidden="true" focusable="false"><path d="M13 3v3.5H9.5M3 13V9.5h3.5M3.6 6.5A4.6 4.6 0 0 1 12.4 5.5L13 6.5M12.4 9.5A4.6 4.6 0 0 1 3.6 10.5L3 9.5" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="square"/></svg>
                            Suggest one
                        </button>
                    </div>
                    <p class="auth-field-hint" id="username-hint">3–30 characters: letters, numbers, dashes and underscores. It's public and shown on your posts.</p>
                    <p class="username-availability-status" id="username-availability" aria-live="polite"></p>
                    @error('username')
                        <p class="form-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    @include('partials.password-field', ['id' => 'password', 'autocomplete' => 'new-password', 'describedBy' => 'password-hint'])
                    <p class="auth-field-hint" id="password-hint">At least 8 characters.</p>
                    @error('password')
                        <p class="form-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="password_confirmation">Confirm password</label>
                    @include('partials.password-field', ['id' => 'password_confirmation', 'autocomplete' => 'new-password'])
                </div>

                <div class="form-group">
                    <label class="form-check auth-panel-terms">
                        <input type="checkbox" name="terms" value="1" required @checked(old('terms'))>
                        <span>I agree to the <a href="{{ route('pages.terms') }}" target="_blank" rel="noopener noreferrer">Terms of Use</a> and <a href="{{ route('pages.privacy') }}" target="_blank" rel="noopener noreferrer">Privacy Policy</a>.</span>
                    </label>
                    @error('terms')
                        <p class="form-error">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" class="btn btn-primary btn-block auth-panel-submit">Create account</button>
            </form>

            <p class="auth-panel-switch">
                Already have an account?
                <a href="{{ route('login') }}">Sign in</a>
            </p>
        </section>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/username-generator.js') }}?v={{ filemtime(public_path('js/username-generator.js')) }}" defer></script>
    <script src="{{ asset('js/username-availability.js') }}?v={{ filemtime(public_path('js/username-availability.js')) }}" defer></script>
    <script src="{{ asset('js/password-toggle.js') }}?v={{ filemtime(public_path('js/password-toggle.js')) }}" defer></script>
@endpush
