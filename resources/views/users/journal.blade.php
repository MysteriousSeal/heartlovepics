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
                        @include('partials.journal-entry-row', ['journal' => $journal, 'isOwner' => $isOwner, 'isLatest' => $loop->first])
                    @endforeach
                </ol>
            @endif
        </section>
    </section>
@endsection
