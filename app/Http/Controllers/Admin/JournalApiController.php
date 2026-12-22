<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivityLog;
use App\Models\Journal;
use App\Models\User;
use App\Support\HtmlSanitizer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class JournalApiController extends Controller
{
    private const PER_PAGE = 50;

    /**
     * Every member's journal entries, newest first. Filter by username, by
     * the day they were written (YYYY-MM-DD, UTC) or by words in the title.
     */
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'username' => ['nullable', 'string', 'exists:users,username'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'search' => ['nullable', 'string', 'max:255'],
        ]);

        $journals = Journal::query()
            ->with('user')
            ->when($filters['username'] ?? null, fn (Builder $query, string $username) => $query
                ->whereHas('user', fn (Builder $user) => $user->where('username', $username)))
            ->when($filters['date'] ?? null, fn (Builder $query, string $date) => $query->whereDate('created_at', $date))
            ->when($filters['search'] ?? null, fn (Builder $query, string $search) => $query->where('title', 'like', "%{$search}%"))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE);

        return response()->json([
            'data' => $journals->getCollection()->map(fn (Journal $journal) => $this->present($journal)),
            'meta' => [
                'current_page' => $journals->currentPage(),
                'last_page' => $journals->lastPage(),
                'per_page' => $journals->perPage(),
                'total' => $journals->total(),
            ],
        ]);
    }

    public function show(Journal $journal): JsonResponse
    {
        return response()->json($this->present($journal));
    }

    /** Permanent: journal entries have no trash. Logged in the activity log. */
    public function destroy(Journal $journal): JsonResponse
    {
        $journal->loadMissing('user');
        $author = $journal->user?->username ?? 'a deleted member';

        $journal->delete();

        AdminActivityLog::record(
            null,
            AdminActivityLog::ACTION_JOURNAL_DELETED,
            "Deleted journal entry \"{$journal->title}\" by {$author}".AdminActivityLog::VIA_API,
            'journal',
            $journal->id,
            $journal->title,
        );

        return response()->json(['deleted' => $journal->id]);
    }

    /**
     * Post a journal entry on behalf of any member, by username. Same limits
     * and HTML sanitising as the member-facing journal form.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'exists:users,username'],
            'title' => ['required', 'string', 'max:'.Journal::TITLE_MAX_LENGTH],
            'body' => ['required', 'string', 'max:'.Journal::BODY_MAX_LENGTH],
            // Optional, to backfill an entry: when it was written. Not in the future.
            'created_at' => ['nullable', 'date', 'before_or_equal:now'],
        ]);

        $author = User::query()->where('username', $validated['username'])->firstOrFail();

        if ($author->is_banned) {
            throw ValidationException::withMessages([
                'username' => 'This member is banned and cannot post journal entries.',
            ]);
        }

        $body = HtmlSanitizer::clean($validated['body']);

        if (HtmlSanitizer::isEmpty($body)) {
            throw ValidationException::withMessages([
                'body' => 'The body has no text left once unsupported HTML is removed.',
            ]);
        }

        $writtenAt = isset($validated['created_at']) ? Carbon::parse($validated['created_at'])->utc() : null;

        if ($writtenAt && $writtenAt->lt($author->created_at)) {
            throw ValidationException::withMessages([
                'created_at' => 'This is before the member joined, on '.$author->created_at->toDateString().'.',
            ]);
        }

        $journal = new Journal([
            'user_id' => $author->id,
            'title' => $validated['title'],
            'body' => $body,
        ]);

        if ($writtenAt) {
            $journal->created_at = $writtenAt;
            $journal->updated_at = $writtenAt;
        }

        $journal->save();

        return response()->json($this->present($journal), 201);
    }

    /**
     * Edit an entry's title and/or body. Only the fields sent change; the
     * body goes through the same sanitising as on create.
     */
    public function update(Request $request, Journal $journal): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:'.Journal::TITLE_MAX_LENGTH],
            'body' => ['sometimes', 'required', 'string', 'max:'.Journal::BODY_MAX_LENGTH],
        ]);

        if ($validated === []) {
            throw ValidationException::withMessages([
                'title' => 'Send at least one of title or body.',
            ]);
        }

        if (array_key_exists('body', $validated)) {
            $validated['body'] = HtmlSanitizer::clean($validated['body']);

            if (HtmlSanitizer::isEmpty($validated['body'])) {
                throw ValidationException::withMessages([
                    'body' => 'The body has no text left once unsupported HTML is removed.',
                ]);
            }
        }

        $journal->update($validated);

        return response()->json($this->present($journal->refresh()));
    }

    /** @return array<string, mixed> */
    private function present(Journal $journal): array
    {
        $journal->loadMissing('user');

        return [
            'id' => $journal->id,
            'title' => $journal->title,
            'body' => $journal->body,
            'username' => $journal->user?->username,
            'url' => route('journals.show', $journal),
            'created_at' => $journal->created_at->toIso8601String(),
            'updated_at' => $journal->updated_at->toIso8601String(),
        ];
    }
}
