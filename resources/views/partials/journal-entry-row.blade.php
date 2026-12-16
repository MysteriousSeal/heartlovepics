{{-- One journal entry in a list: the profile journal tab and "More from" on an entry. --}}
<li class="journal-entry {{ ($isLatest ?? false) ? 'journal-entry--latest' : '' }}">
    <time class="journal-entry-date" datetime="{{ $journal->created_at->toIso8601String() }}">
        <span class="journal-entry-day">{{ $journal->created_at->format('j') }}</span>
        <span class="journal-entry-month">{{ $journal->created_at->format('M Y') }}</span>
    </time>

    <div class="journal-entry-body">
        @if ($isLatest ?? false)
            <p class="journal-entry-eyebrow">Latest entry</p>
        @endif
        <{{ $heading ?? 'h3' }} class="journal-entry-title">
            <a href="{{ route('journals.show', $journal) }}" class="journal-entry-link">{{ $journal->title }}</a>
        </{{ $heading ?? 'h3' }}>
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
            @if ($isOwner ?? false)
                <span aria-hidden="true">·</span>
                <a href="{{ route('profile.journal.edit', $journal) }}" class="journal-entry-edit">Edit<span class="sr-only"> {{ $journal->title }}</span></a>
            @endif
        </p>
    </div>

    <span class="journal-entry-arrow" aria-hidden="true">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
    </span>
</li>
