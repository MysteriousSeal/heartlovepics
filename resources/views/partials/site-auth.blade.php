<div class="site-auth">
    @if (auth()->check() && auth()->user()->canUploadImages())
        <a href="{{ route('profile.images.create') }}" class="site-upload-btn" title="Upload image" aria-label="Upload image">
            <svg class="site-upload-icon" viewBox="0 0 16 16" width="14" height="14" aria-hidden="true">
                <path d="M8 3.5v9M3.5 8h9" stroke="currentColor" stroke-width="1.5" stroke-linecap="square"></path>
            </svg>
            <span class="site-upload-label" aria-hidden="true">Upload</span>
        </a>
    @endif
    <button
        type="button"
        class="theme-toggle-btn"
        id="theme-toggle"
        data-theme="{{ $theme ?? \App\Support\ThemePreference::resolve(request()) }}"
        title="{{ ($theme ?? \App\Support\ThemePreference::resolve(request())) === 'dark' ? 'Switch to light mode' : 'Switch to dark mode' }}"
        aria-label="{{ ($theme ?? \App\Support\ThemePreference::resolve(request())) === 'dark' ? 'Switch to light mode' : 'Switch to dark mode' }}"
    >
        <span class="theme-toggle-icon theme-toggle-icon-sun" aria-hidden="true">☀</span>
        <span class="theme-toggle-icon theme-toggle-icon-moon" aria-hidden="true">☾</span>
    </button>
    <span class="site-header-divider" aria-hidden="true"></span>
    @auth
        <a
            href="{{ route('notifications.index') }}"
            class="notifications-bell"
            data-unread-url="{{ route('notifications.unread-count') }}"
            title="Notifications"
            aria-label="{{ ($unreadNotificationCount ?? 0) > 0 ? ($unreadNotificationCount . ' unread notifications') : 'Notifications' }}"
        >
            <svg class="notifications-bell-icon" viewBox="0 0 24 24" width="16" height="16" aria-hidden="true">
                <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9M13.73 21a2 2 0 0 1-3.46 0" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            <span
                class="notifications-bell-badge"
                @if (($unreadNotificationCount ?? 0) <= 0) hidden @endif
            >{{ ($unreadNotificationCount ?? 0) > 99 ? '99+' : ($unreadNotificationCount ?? 0) }}</span>
        </a>
        <a href="{{ route('users.show', auth()->user()) }}" class="site-auth-profile">
            @include('partials.user-avatar', [
                'user' => auth()->user(),
                'class' => 'site-auth-avatar',
                'width' => 36,
                'height' => 36,
            ])
            <span class="site-auth-name">{{ auth()->user()->username }}</span>
        </a>
        <form action="{{ route('logout') }}" method="POST" class="site-auth-logout">
            @csrf
            <button type="submit" class="btn btn-sm btn-secondary">Logout</button>
        </form>
        @php $me = auth()->user(); @endphp
        <div class="site-account" data-account-menu>
            <button
                type="button"
                class="site-account-toggle"
                id="site-account-toggle"
                aria-haspopup="true"
                aria-expanded="false"
                aria-controls="site-account-menu"
                title="Your account"
            >
                @include('partials.user-avatar', [
                    'user' => $me,
                    'class' => 'site-auth-avatar',
                    'width' => 28,
                    'height' => 28,
                ])
                <span class="site-auth-name">{{ $me->username }}</span>
                <svg class="site-account-chevron" viewBox="0 0 16 16" width="12" height="12" aria-hidden="true">
                    <path d="M4 6l4 4 4-4" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </button>
            <div class="site-account-menu" id="site-account-menu" aria-labelledby="site-account-toggle" hidden>
                <a href="{{ route('users.show', $me) }}" class="site-account-head">
                    <span class="site-account-head-name">{{ $me->username }}</span>
                    <span class="site-account-head-hint">View your profile</span>
                </a>
                <div class="site-account-group">
                    <a href="{{ route('users.bookmarks', $me) }}" class="site-account-item">Bookmarks</a>
                    <a href="{{ route('users.likes', $me) }}" class="site-account-item">Likes</a>
                    <a href="{{ route('users.journal', $me) }}" class="site-account-item">Journal</a>
                    @if ($me->canUploadImages())
                        <a href="{{ route('users.drafts', $me) }}" class="site-account-item">Drafts</a>
                    @endif
                    <a href="{{ route('users.stats', $me) }}" class="site-account-item">Stats</a>
                    @if ($me->is_admin)
                        <a href="{{ route('users.missing-info', $me) }}" class="site-account-item">Missing info</a>
                    @endif
                </div>
                <div class="site-account-group">
                    <a href="{{ route('profile.edit') }}" class="site-account-item">Edit profile</a>
                    @if ($me->is_admin)
                        <a href="{{ route('admin.dashboard') }}" class="site-account-item">Admin dashboard</a>
                    @endif
                </div>
                <form action="{{ route('logout') }}" method="POST" class="site-account-group">
                    @csrf
                    <button type="submit" class="site-account-item site-account-logout">Log out</button>
                </form>
            </div>
        </div>
    @else
        <a href="{{ route('login') }}" class="btn btn-sm btn-secondary">Login</a>
        <a href="{{ route('register') }}" class="btn btn-sm btn-primary">Register</a>
    @endauth
</div>