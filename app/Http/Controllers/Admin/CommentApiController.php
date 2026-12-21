<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivityLog;
use App\Models\Comment;
use App\Models\Image;
use App\Models\User;
use App\Services\CommentService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CommentApiController extends Controller
{
    private const PER_PAGE = 50;

    private const BODY_RULES = ['string', 'max:'.Comment::BODY_MAX_LENGTH];

    /**
     * Comments and replies, newest first, 50 per page. Filters combine:
     * ?search= (text or author), ?image= (id or slug), ?username=,
     * ?type=top|replies.
     */
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'image' => ['nullable', 'string', 'max:255'],
            'username' => ['nullable', 'string', 'exists:users,username'],
            'type' => ['nullable', 'in:top,replies'],
        ]);

        $comments = $this->query()
            ->when($filters['search'] ?? null, fn (Builder $query, string $search) => $query
                ->where(fn (Builder $match) => $match
                    ->where('body', 'like', "%{$search}%")
                    ->orWhere('author_name', 'like', "%{$search}%")))
            ->when($filters['image'] ?? null, fn (Builder $query, string $image) => $query
                ->where('image_id', $this->findImage($image)->id))
            ->when($filters['username'] ?? null, fn (Builder $query, string $username) => $query
                ->whereHas('user', fn (Builder $user) => $user->where('username', $username)))
            ->when(($filters['type'] ?? null) === 'top', fn (Builder $query) => $query->whereNull('parent_id'))
            ->when(($filters['type'] ?? null) === 'replies', fn (Builder $query) => $query->whereNotNull('parent_id'))
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE);

        return response()->json([
            'data' => $comments->getCollection()->map(fn (Comment $comment) => $this->present($comment)),
            'meta' => [
                'current_page' => $comments->currentPage(),
                'last_page' => $comments->lastPage(),
                'per_page' => $comments->perPage(),
                'total' => $comments->total(),
            ],
        ]);
    }

    /** One comment with its direct replies, oldest first. */
    public function show(int $comment): JsonResponse
    {
        $replies = $this->query()->where('parent_id', $comment)->orderBy('id')->get();

        return response()->json([
            ...$this->present($this->query()->findOrFail($comment)),
            'replies' => $replies->map(fn (Comment $reply) => $this->present($reply)),
        ]);
    }

    /** Post a comment, or a reply with parent_id, as any member by username. */
    public function store(Request $request, string $idOrSlug, CommentService $comments): JsonResponse
    {
        $image = $this->findImage($idOrSlug);

        $validated = $request->validate([
            'username' => ['required', 'string', 'exists:users,username'],
            'body' => ['required', ...self::BODY_RULES],
            'parent_id' => ['nullable', 'integer'],
        ]);

        $author = User::query()->where('username', $validated['username'])->firstOrFail();

        if ($author->is_banned) {
            throw ValidationException::withMessages([
                'username' => 'This member is banned and cannot comment.',
            ]);
        }

        if (! $image->isVisibleTo($author)) {
            throw ValidationException::withMessages([
                'username' => 'This member cannot see this post, so they cannot comment on it.',
            ]);
        }

        $parent = null;

        if (isset($validated['parent_id'])) {
            $parent = $image->comments()->find($validated['parent_id'])
                ?? throw ValidationException::withMessages([
                    'parent_id' => 'There is no such comment on this post.',
                ]);
        }

        $comment = $comments->post($image, $author, $author->username, $validated['body'], $parent);
        $this->log(AdminActivityLog::ACTION_COMMENT_CREATED, 'Posted', $comment);

        return response()->json($this->present($this->query()->findOrFail($comment->id)), 201);
    }

    /** Edit a comment's text. Nobody is notified again. */
    public function update(Request $request, Comment $comment): JsonResponse
    {
        $validated = $request->validate(['body' => ['required', ...self::BODY_RULES]]);

        $comment->update($validated);

        if ($comment->wasChanged('body')) {
            $this->log(AdminActivityLog::ACTION_COMMENT_UPDATED, 'Edited', $comment);
        }

        return response()->json($this->present($this->query()->findOrFail($comment->id)));
    }

    /** Delete a comment. Its replies, at every level, go with it. */
    public function destroy(Comment $comment): JsonResponse
    {
        $replies = 0;
        $level = [$comment->id];

        while (($level = Comment::query()->whereIn('parent_id', $level)->pluck('id')->all()) !== []) {
            $replies += count($level);
        }

        $comment->delete();
        $this->log(AdminActivityLog::ACTION_COMMENT_DELETED, 'Deleted', $comment);

        return response()->json([
            'deleted' => $comment->id,
            'deleted_replies' => $replies,
        ]);
    }

    private function query(): Builder
    {
        return Comment::query()->with(['image', 'user'])->withCount(['likes', 'replies']);
    }

    /** By numeric id when all digits, by slug otherwise, like the image API. */
    private function findImage(string $idOrSlug): Image
    {
        return Image::query()->where(ctype_digit($idOrSlug) ? 'id' : 'slug', $idOrSlug)->firstOrFail();
    }

    private function log(string $action, string $verb, Comment $comment): void
    {
        AdminActivityLog::record(
            null,
            $action,
            "{$verb} comment by {$comment->author_name} on \"".($comment->image?->title ?? 'a deleted image').'"'.AdminActivityLog::VIA_API,
            'comment',
            $comment->id,
            $comment->author_name,
        );
    }

    /** @return array<string, mixed> */
    private function present(Comment $comment): array
    {
        return [
            'id' => $comment->id,
            'parent_id' => $comment->parent_id,
            'author_name' => $comment->author_name,
            // Null for guests and deleted accounts.
            'username' => $comment->user?->username,
            'body' => $comment->body,
            'likes_count' => $comment->likes_count,
            'replies_count' => $comment->replies_count,
            // Null when the post is in the trash.
            'image' => $comment->image ? [
                'id' => $comment->image->id,
                'slug' => $comment->image->slug,
                'title' => $comment->image->title,
            ] : null,
            'url' => $comment->image ? route('images.show', $comment->image->slug).'#comment-'.$comment->id : null,
            'created_at' => $comment->created_at?->toIso8601String(),
            'updated_at' => $comment->updated_at?->toIso8601String(),
        ];
    }
}
