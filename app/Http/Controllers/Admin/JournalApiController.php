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

        return response()->json([
            'id' => $journal->id,
            'title' => $journal->title,
            'body' => $journal->body,
            'username' => $author->username,
            'url' => route('journals.show', $journal),
            'created_at' => $journal->created_at->toIso8601String(),
        ], 201);
    }
}
