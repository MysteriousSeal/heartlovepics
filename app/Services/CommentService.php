<?php

namespace App\Services;

use App\Models\Comment;
use App\Models\Image;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class CommentService
{
    public function __construct(private NotificationService $notifications) {}

    /** Posts a comment (or a reply, given a parent on the same post) and notifies the people involved. */
    public function post(Image $image, ?User $author, string $authorName, string $body, ?Comment $parent = null): Comment
    {
        if ($parent && $parent->depth() >= Comment::MAX_REPLY_DEPTH) {
            throw ValidationException::withMessages([
                'body' => 'Replies cannot be nested deeper than '.Comment::MAX_REPLY_DEPTH.' levels.',
            ]);
        }

        $comment = $image->comments()->create([
            'parent_id' => $parent?->id,
            'user_id' => $author?->id,
            'author_name' => $authorName,
            'body' => $body,
        ]);

        $this->notifications->recordImageComment($image, $comment, $author);
        $this->notifications->recordCommentMentions($image, $comment, $author, $parent);

        if ($parent) {
            $this->notifications->recordCommentReply($comment, $parent, $author);
        }

        return $comment;
    }
}
