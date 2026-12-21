@extends('layouts.app')

@section('title', 'Missing info — ' . $user->username . ' — HeartLovePics')
@section('robots', 'noindex, nofollow')

@section('content')
    <section class="user-profile">
        @include('partials.flash')

        @include('partials.user-profile-header', compact('user', 'isOwner', 'uploadCount', 'isFollowing', 'followersCount', 'followingCount'))

        @include('partials.user-profile-tabs', compact('user', 'activeTab', 'uploadCount', 'likedCount', 'bookmarkCount', 'draftCount', 'journalCount', 'isOwner', 'gapCounts'))

        <section class="missing-info" aria-labelledby="missing-info-title">
            <header class="missing-info-header">
                <div>
                    <h2 class="missing-info-title" id="missing-info-title">Posts missing information</h2>
                    <p class="missing-info-lead">Every post on the site, by any author, that has no description, no meta description, no alt text or no tags. Only admins see this.</p>
                </div>
                <nav class="missing-info-filters" aria-label="Filter by what is missing">
                    <a href="{{ route('users.missing-info', $user) }}" class="missing-info-filter {{ $missing === null ? 'is-active' : '' }}" @if ($missing === null) aria-current="page" @endif>
                        All <span>{{ number_format($gapCounts['all']) }}</span>
                    </a>
                    @foreach (\App\Support\SeoGaps::FILTERS as $key => $label)
                        <a href="{{ route('users.missing-info', [$user, 'missing' => $key]) }}" class="missing-info-filter {{ $missing === $key ? 'is-active' : '' }}" @if ($missing === $key) aria-current="page" @endif>
                            {{ $label }} <span>{{ number_format($gapCounts[$key]) }}</span>
                        </a>
                    @endforeach
                </nav>
            </header>

            @if ($images->isEmpty())
                <p class="missing-info-empty">Nothing missing here. Every post has {{ $missing ? strtolower(substr(\App\Support\SeoGaps::FILTERS[$missing], 3)) : 'a description, a meta description, alt text and tags' }}.</p>
            @else
                <div class="missing-info-table-wrap">
                    <table class="missing-info-table">
                        <thead>
                            <tr>
                                <th scope="col">ID</th>
                                <th scope="col">Post</th>
                                <th scope="col">Author</th>
                                <th scope="col">Missing</th>
                                <th scope="col"><span class="sr-only">Actions</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($images as $image)
                                @php $gaps = \App\Support\SeoGaps::missingFor($image); @endphp
                                <tr>
                                    <td class="missing-info-id">{{ $image->id }}</td>
                                    <td>
                                        <div class="missing-info-post">
                                            <img src="{{ $image->thumbnail_url }}" alt="" width="48" height="48" loading="lazy">
                                            <div>
                                                <a href="{{ route('images.show', $image->slug) }}" class="missing-info-post-title">{{ $image->title }}</a>
                                                <span class="missing-info-post-meta">
                                                    {{ $image->created_at?->format('M j, Y') }}
                                                    @unless ($image->is_published) · Draft @endunless
                                                    @if ($image->is_private) · Private @endif
                                                </span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="missing-info-author">{{ $image->user ? '@'.$image->user->username : '—' }}</td>
                                    <td>
                                        <ul class="missing-info-gaps">
                                            @foreach ($gaps as $gap)
                                                <li class="missing-info-gap">{{ \App\Support\SeoGaps::FILTERS[$gap] }}</li>
                                            @endforeach
                                        </ul>
                                    </td>
                                    <td class="missing-info-action">
                                        <a href="{{ route('admin.images.edit', $image) }}" class="btn btn-secondary btn-sm">Edit<span class="sr-only"> {{ $image->title }}</span></a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @include('partials.gallery-pagination', ['images' => $images])
            @endif
        </section>
    </section>
@endsection
