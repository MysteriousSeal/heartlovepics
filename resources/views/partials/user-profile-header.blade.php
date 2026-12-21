@php
    $figures = \App\Support\ProfileFigures::for($user);
    $profileBadges = \App\Support\ProfileBadges::for($user);
    // The banner is member-uploaded and may be explicit: blur it like an NSFW
    // post until the visitor turns adult content on. Owners always see theirs.
    $blurBanner = ! $isOwner && ! \App\Support\NsfwPreference::isEnabled(request());
    $followers = $followersCount ?? 0;
@endphp

<header class="profile-masthead {{ $user->hasBanner() ? '' : 'profile-masthead--no-banner' }}" style="--profile-hue: {{ crc32($user->username) % 360 }}">
    <div class="profile-masthead-banner {{ $blurBanner && $user->hasBanner() ? 'is-nsfw' : '' }}" @if ($user->hasBanner()) data-is-nsfw="1" @endif>
        @if ($user->hasBanner())
            <img src="{{ $user->banner_url }}" alt="" fetchpriority="high">
        @endif
    </div>

    <div class="profile-masthead-body">
        <div class="profile-masthead-identity">
            <div class="profile-masthead-avatar-wrap">
                @include('partials.user-avatar', [
                    'user' => $user,
                    'class' => 'profile-masthead-avatar',
                    'width' => 112,
                    'height' => 112,
                ])
            </div>

            <div class="profile-masthead-text">
                <p class="profile-masthead-eyebrow">
                    <span>Member since <time datetime="{{ $user->created_at->toDateString() }}">{{ $user->created_at->format('F Y') }}</time></span>
                    <span aria-hidden="true">·</span>
                    <span>Follows {{ number_format($followingCount ?? 0) }}</span>
                </p>
                <h1 class="profile-masthead-name">{{ '@'.$user->username }}</h1>
                @if (! empty($profileBadges))
                    <ul class="profile-masthead-badges" aria-label="Milestones">
                        @foreach ($profileBadges as $badge)
                            <li>{{ $badge['label'] }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <div class="profile-masthead-actions">
                @if ($isOwner)
                    <a href="{{ route('profile.edit') }}" class="btn btn-secondary">Edit profile</a>
                @else
                    @include('partials.follow-button', compact('user', 'isOwner', 'isFollowing'))
                @endif
            </div>
        </div>

        <div class="profile-masthead-details">
            @if ($user->hasBio())
                <div class="profile-masthead-bio" data-profile-bio>
                    <div class="profile-masthead-bio-text" id="profile-bio-{{ $user->id }}">{!! $user->bio_html !!}</div>
                    <button type="button" class="profile-masthead-bio-toggle" aria-expanded="false" aria-controls="profile-bio-{{ $user->id }}" hidden>Read more</button>
                </div>
            @else
                <div></div>
            @endif

            <ul class="profile-masthead-figures" aria-label="{{ '@'.$user->username }} in numbers">
                <li class="profile-masthead-figure">
                    <span class="profile-masthead-figure-value">{{ \App\Support\ProfileFigures::compact($figures['posts']) }}</span>
                    <span class="profile-masthead-figure-label">{{ \Illuminate\Support\Str::plural('Post', $figures['posts']) }}</span>
                </li>
                <li class="profile-masthead-figure">
                    <span class="profile-masthead-figure-value" title="{{ number_format($figures['views']) }}">{{ \App\Support\ProfileFigures::compact($figures['views']) }}</span>
                    <span class="profile-masthead-figure-label">{{ \Illuminate\Support\Str::plural('View', $figures['views']) }}</span>
                </li>
                <li class="profile-masthead-figure">
                    <span class="profile-masthead-figure-value" title="{{ number_format($figures['likes']) }}">{{ \App\Support\ProfileFigures::compact($figures['likes']) }}</span>
                    <span class="profile-masthead-figure-label">{{ \Illuminate\Support\Str::plural('Like', $figures['likes']) }}</span>
                </li>
                {{-- follows.js updates .user-profile-stat-value / -label inside [data-followers-count]. --}}
                <li class="profile-masthead-figure" data-followers-count>
                    <span class="profile-masthead-figure-value user-profile-stat-value">{{ number_format($followers) }}</span>
                    <span class="profile-masthead-figure-label user-profile-stat-label">{{ \Illuminate\Support\Str::plural('follower', $followers) }}</span>
                </li>
            </ul>
        </div>
    </div>
</header>

@once
    @push('scripts')
        <script src="{{ asset('js/profile-bio.js') }}?v={{ filemtime(public_path('js/profile-bio.js')) }}" defer></script>
    @endpush
@endonce
