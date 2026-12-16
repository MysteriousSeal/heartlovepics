@extends('layouts.app')

@section('title', $journal->title . ' — HeartLovePics')
@section('meta_description', \Illuminate\Support\Str::limit($journal->excerpt ?: $journal->body_plain, 160))
@section('canonical', route('journals.show', $journal))

@push('meta')
    @include('partials.og-meta', [
        'title' => $journal->title . ' — HeartLovePics',
        'description' => \Illuminate\Support\Str::limit($journal->excerpt ?: $journal->body_plain, 160),
        'url' => url(route('journals.show', $journal, absolute: false)),
    ])
@endpush

@section('content')
    <div class="journal-page">
        <a href="{{ route('users.journal', $author) }}" class="back-link journal-page-back">&larr; {{ '@'.$author->username }}'s journal</a>

        @include('partials.flash')

        <article class="journal-article" aria-labelledby="journal-title">
            <header class="journal-article-header">
                <p class="journal-article-eyebrow">Journal entry</p>
                <h1 class="journal-article-title" id="journal-title">{{ $journal->title }}</h1>

                <div class="journal-article-byline">
                    <a href="{{ route('users.show', $author) }}" class="journal-article-author">
                        <span aria-hidden="true">
                            @include('partials.user-avatar', [
                                'user' => $author,
                                'alt' => '',
                                'class' => 'journal-article-avatar',
                                'width' => 36,
                                'height' => 36,
                            ])
                        </span>
                        <span class="journal-article-author-name">{{ '@'.$author->username }}</span>
                    </a>
                    <p class="journal-article-meta">
                        <time datetime="{{ $journal->created_at->toIso8601String() }}">{{ $journal->created_at->format('F j, Y') }}</time>
                        <span aria-hidden="true">·</span>
                        <span>{{ $journal->reading_minutes }} min read</span>
                        @if ($journal->updated_at->gt($journal->created_at->copy()->addMinute()))
                            <span aria-hidden="true">·</span>
                            <span>Edited <time datetime="{{ $journal->updated_at->toIso8601String() }}">{{ $journal->updated_at->format('M j, Y') }}</time></span>
                        @endif
                    </p>

                    @if ($canManage)
                        <div class="journal-article-actions">
                            <a href="{{ route('profile.journal.edit', $journal) }}" class="btn btn-secondary btn-sm">Edit</a>
                            <form
                                method="POST"
                                action="{{ route('profile.journal.destroy', $journal) }}"
                                class="image-delete-form"
                                data-confirm="Delete this journal entry permanently? This cannot be undone."
                            >
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                            </form>
                        </div>
                    @endif
                </div>
            </header>

            <div class="journal-article-body">
                {!! $journal->body_html !!}
            </div>

            <footer class="journal-article-footer">
                <div class="journal-author-card">
                    <a href="{{ route('users.show', $author) }}" class="journal-author-card-avatar" tabindex="-1" aria-hidden="true">
                        @include('partials.user-avatar', [
                            'user' => $author,
                            'alt' => '',
                            'class' => 'journal-author-card-img',
                            'width' => 56,
                            'height' => 56,
                        ])
                    </a>
                    <div class="journal-author-card-text">
                        <p class="journal-author-card-label">Written by</p>
                        <a href="{{ route('users.show', $author) }}" class="journal-author-card-name">{{ '@'.$author->username }}</a>
                        <p class="journal-author-card-stats">
                            {{ number_format($figures['posts']) }} {{ \Illuminate\Support\Str::plural('post', $figures['posts']) }}
                            <span aria-hidden="true">·</span>
                            {{ number_format($journalCount) }} journal {{ \Illuminate\Support\Str::plural('entry', $journalCount) }}
                        </p>
                    </div>
                    <div class="journal-author-card-action">
                        @if (auth()->check() && ! $isOwner)
                            @include('partials.follow-button', ['user' => $author, 'isOwner' => false, 'isFollowing' => $isFollowing])
                        @else
                            <a href="{{ route('users.show', $author) }}" class="btn btn-secondary btn-sm">View profile</a>
                        @endif
                    </div>
                </div>

                @if ($older || $newer)
                    <nav class="journal-pager" aria-label="More entries">
                        @if ($older)
                            <a href="{{ route('journals.show', $older) }}" class="journal-pager-link journal-pager-link--older" rel="prev">
                                <span class="journal-pager-label">&larr; Older entry</span>
                                <span class="journal-pager-title">{{ $older->title }}</span>
                            </a>
                        @else
                            <span></span>
                        @endif
                        @if ($newer)
                            <a href="{{ route('journals.show', $newer) }}" class="journal-pager-link journal-pager-link--newer" rel="next">
                                <span class="journal-pager-label">Newer entry &rarr;</span>
                                <span class="journal-pager-title">{{ $newer->title }}</span>
                            </a>
                        @endif
                    </nav>
                @endif
            </footer>
        </article>

        @if ($moreEntries->isNotEmpty())
            <section class="journal-more" aria-labelledby="journal-more-title">
                <div class="journal-more-header">
                    <h2 class="journal-more-title" id="journal-more-title">More from {{ '@'.$author->username }}'s journal</h2>
                    <a href="{{ route('users.journal', $author) }}" class="journal-more-all">All {{ number_format($journalCount) }} entries &rarr;</a>
                </div>
                <ol class="journal-index">
                    @foreach ($moreEntries as $entry)
                        @include('partials.journal-entry-row', ['journal' => $entry, 'isOwner' => false, 'heading' => 'h3'])
                    @endforeach
                </ol>
            </section>
        @endif
    </div>
@endsection
