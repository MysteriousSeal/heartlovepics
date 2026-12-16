<?php

namespace App\Http\Controllers;

use App\Models\Journal;
use App\Services\FollowService;
use App\Support\HtmlSanitizer;
use App\Support\ProfileFigures;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JournalController extends Controller
{
    public function show(Journal $journal, Request $request, FollowService $follows): View
    {
        $journal->load('user');
        $author = $journal->user;
        $canManage = $journal->canBeManagedBy($request->user());
        $isOwner = $request->user()?->is($author) ?? false;

        $siblings = Journal::query()->where('user_id', $author->id)->whereKeyNot($journal->id);

        // Entries can share a timestamp, so id breaks ties in both directions.
        $older = (clone $siblings)
            ->where(fn ($q) => $q->where('created_at', '<', $journal->created_at)
                ->orWhere(fn ($q) => $q->where('created_at', $journal->created_at)->where('id', '<', $journal->id)))
            ->orderByDesc('created_at')->orderByDesc('id')
            ->first();
        $newer = (clone $siblings)
            ->where(fn ($q) => $q->where('created_at', '>', $journal->created_at)
                ->orWhere(fn ($q) => $q->where('created_at', $journal->created_at)->where('id', '>', $journal->id)))
            ->orderBy('created_at')->orderBy('id')
            ->first();

        $moreEntries = (clone $siblings)
            ->whereKeyNot(array_filter([$older?->id, $newer?->id]))
            ->latest()->orderByDesc('id')
            ->take(3)
            ->get();

        $journalCount = Journal::where('user_id', $author->id)->count();
        $figures = ProfileFigures::for($author);
        $isFollowing = $follows->isFollowing($author, $request);

        return view('journals.show', compact(
            'journal', 'author', 'canManage', 'isOwner', 'older', 'newer',
            'moreEntries', 'journalCount', 'figures', 'isFollowing',
        ));
    }

    public function create(Request $request): View|RedirectResponse
    {
        if ($request->user()->is_banned) {
            return redirect()->route('home');
        }

        return view('journals.create');
    }

    public function store(Request $request): RedirectResponse
    {
        abort_if($request->user()->is_banned, 403, 'Your account is restricted from posting.');

        $validated = $this->validated($request);

        $journal = Journal::create([
            'user_id' => $request->user()->id,
            'title' => $validated['title'],
            'body' => HtmlSanitizer::clean($validated['body']),
        ]);

        return redirect()
            ->route('journals.show', $journal)
            ->with('success', 'Journal posted.');
    }

    public function edit(Journal $journal): View
    {
        $this->authorizeOwner($journal);

        return view('journals.edit', compact('journal'));
    }

    public function update(Request $request, Journal $journal): RedirectResponse
    {
        $this->authorizeOwner($journal);

        $validated = $this->validated($request);

        $journal->update([
            'title' => $validated['title'],
            'body' => HtmlSanitizer::clean($validated['body']),
        ]);

        return redirect()
            ->route('journals.show', $journal)
            ->with('success', 'Journal updated.');
    }

    public function destroy(Journal $journal): RedirectResponse
    {
        $this->authorizeOwner($journal);
        $user = $journal->user;

        $journal->delete();

        return redirect()
            ->route('users.journal', $user)
            ->with('success', 'Journal deleted.');
    }

    /** @return array{title: string, body: string} */
    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:'.Journal::TITLE_MAX_LENGTH],
            'body' => ['required', 'string', 'max:'.Journal::BODY_MAX_LENGTH],
        ]);
    }

    private function authorizeOwner(Journal $journal): void
    {
        abort_unless($journal->canBeManagedBy(auth()->user()), 403);
    }
}
