@extends('layouts.app')

@section('title', 'Sign in — HeartLovePics')
@section('robots', 'noindex, follow')

@section('content')
    <div class="auth-split">
        @include('partials.auth-showcase', [
            'heading' => 'Welcome back.',
            'lead' => 'Your likes, bookmarks and the artists you follow are right where you left them.',
        ])

        <section class="auth-panel" aria-labelledby="auth-title">
            <header class="auth-panel-head">
                <h1 class="auth-panel-title" id="auth-title">Sign in</h1>
                <p class="auth-panel-lead">Use your username and password.</p>
            </header>

            @include('partials.flash', ['hideFieldErrors' => true])

            <form method="POST" action="{{ route('login.submit') }}" class="auth-panel-form" novalidate>
                @csrf

                <div class="form-group">
                    <label for="username">Username</label>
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
                        @error('username') aria-invalid="true" aria-describedby="username-error" @enderror
                    >
                    @error('username')
                        <p class="form-error" id="username-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    @include('partials.password-field', ['id' => 'password', 'autocomplete' => 'current-password'])
                    @error('password')
                        <p class="form-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="form-group auth-panel-remember">
                    <label class="form-check">
                        <input type="checkbox" name="remember" value="1" @checked(old('remember', true))>
                        Keep me signed in
                    </label>
                </div>

                <button type="submit" class="btn btn-primary btn-block auth-panel-submit">Sign in</button>
            </form>

            <p class="auth-panel-switch">
                New to HeartLovePics?
                <a href="{{ route('register') }}">Create an account</a>
            </p>
        </section>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/password-toggle.js') }}?v={{ filemtime(public_path('js/password-toggle.js')) }}" defer></script>
@endpush
