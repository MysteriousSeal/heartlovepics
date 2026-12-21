<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCommentRequest;
use App\Models\Image;
use App\Services\CommentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    public function store(StoreCommentRequest $request, string $slug, CommentService $comments): RedirectResponse
    {
        if ($request->user()?->is_banned) {
            abort(403, 'Your account is restricted from commenting.');
        }

        $image = $this->findImageForComment($slug, $request);

        $parentId = $request->input('parent_id');
        $parent = $parentId ? $image->comments()->findOrFail($parentId) : null;

        $user = $request->user();
        $authorName = $user
            ? $user->username
            : ($request->input('author_name') ?: 'Anonymous');

        $comments->post($image, $user, $authorName, $request->input('body'), $parent);

        return redirect()
            ->route('images.show', $slug)
            ->with('success', 'Comment added.')
            ->withFragment($parentId ? 'comment-'.$parentId : 'comments');
    }

    private function findImageForComment(string $slug, Request $request): Image
    {
        $image = Image::query()->where('slug', $slug)->firstOrFail();

        if (! $image->isVisibleTo($request->user())) {
            abort(404);
        }

        return $image;
    }
}