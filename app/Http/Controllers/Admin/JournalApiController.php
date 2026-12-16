<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Journal;
use App\Models\User;
use App\Support\HtmlSanitizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class JournalApiController extends Controller
{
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

        $journal = Journal::create([
            'user_id' => $author->id,
            'title' => $validated['title'],
            'body' => $body,
        ]);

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
