@extends('layouts.app')

@section('title', 'Journal — ' . $user->username . ' — HeartLovePics')
@section('meta_description', 'Journal entries posted by ' . $user->username . ' on HeartLovePics.')
@section('canonical', route('users.journal', $user))

@push('meta')
    @include('partials.og-meta', [
        'title' => '@' . $user->username . ' — Journal — HeartLovePics',
        'description' => 'Journal entries posted by ' . $user->username . ' on HeartLovePics.',
        'url' => route('users.journal', $user),
        'image' => $ogImage ?? null,
    ])
@endpush

@section('content')
    <section class="user-profile">
        @include('partials.flash')

        @include('partials.user-profile-header', compact('user', 'isOwner', 'uploadCount', 'isFollowing', 'followersCount', 'followingCount'))

        @include('partials.user-profile-tabs', compact('user', 'activeTab', 'uploadCount', 'likedCount', 'bookmarkCount', 'draftCount', 'journalCount', 'isOwner'))

        <div class="gallery-toolbar profile-gallery-toolbar">
            <div class="gallery-toolbar-heading">
                <h2 class="gallery-toolbar-title">Journal</h2>
                @if ($journals->isNotEmpty())
                    <p class="gallery-toolbar-meta">{{ number_format($journals->count()) }} {{ \Illuminate\Support\Str::plural('entry', $journals->count()) }}<span aria-hidden="true"> · </span>Newest first</p>
                @endif
            </div>
            @if ($isOwner)
                <div class="gallery-toolbar-controls journal-toolbar-actions">
                    <a href="{{ route('profile.journal.create') }}" class="btn btn-primary btn-sm">New entry</a>
                </div>
            @endif
        </div>

        <section class="user-profile-journal" aria-label="Journal entries">
            @if ($journals->isEmpty())
                @include('partials.empty-state-suggestions', [
                    'message' => $isOwner
                        ? 'You have not posted any journal entries yet.'
                        : $user->username . ' has not posted any journal entries yet.',
                    'suggestions' => $isOwner
                        ? [['label' => 'Write your first entry', 'url' => route('profile.journal.create')]]
                        : [['label' => 'View ' . $user->username . '\'s images', 'url' => route('users.show', $user)]],
                ])
            @else
                <ol class="journal-index">
                    @foreach ($journals as $journal)
                        <li class="journal-entry {{ $loop->first ? 'journal-entry--latest' : '' }}">
                            <time class="journal-entry-date" datetime="{{ $journal->created_at->toIso8601String() }}">
                                <span class="journal-entry-day">{{ $journal->created_at->format('j') }}</span>
                                <span class="journal-entry-month">{{ $journal->created_at->format('M Y') }}</span>
                            </time>

                            <div class="journal-entry-body">
                                @if ($loop->first)
                                    <p class="journal-entry-eyebrow">Latest entry</p>
                                @endif
                                <h3 class="journal-entry-title">
                                    <a href="{{ route('journals.show', $journal) }}" class="journal-entry-link">{{ $journal->title }}</a>
                                </h3>
                                @if ($journal->lead_heading && $journal->lead_heading !== $journal->title)
                                    <p class="journal-entry-dek">{{ $journal->lead_heading }}</p>
                                @endif
                                @if ($journal->excerpt !== '')
                                    <p class="journal-entry-excerpt">{{ \Illuminate\Support\Str::limit($journal->excerpt, 260) }}</p>
                                @endif
                                <p class="journal-entry-meta">
                                    <span>{{ $journal->reading_minutes }} min read</span>
                                    @if ($journal->updated_at->gt($journal->created_at->copy()->addMinute()))
                                        <span aria-hidden="true">·</span>
                                        <span>Edited {{ $journal->updated_at->format('M j') }}</span>
                                    @endif
                                    @if ($isOwner)
                                        <span aria-hidden="true">·</span>
                                        <a href="{{ route('profile.journal.edit', $journal) }}" class="journal-entry-edit">Edit<span class="sr-only"> {{ $journal->title }}</span></a>
                                    @endif
                                </p>
                            </div>

                            <span class="journal-entry-arrow" aria-hidden="true">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                            </span>
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>
    </section>
@endsection
