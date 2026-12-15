<section class="image-comments" id="comments">
    <h2 class="comments-title">
        Comments
        @if (($image->comments_count ?? 0) > 0)
            <span class="comments-count">{{ number_format($image->comments_count) }}</span>
        @endif
    </h2>

    @if ($canComment)
        <form method="POST" action="{{ route('images.comments.store', $image->slug) }}" class="comment-form comment-composer">
            @csrf

            <label for="body" class="sr-only">Comment</label>
            <div class="comment-composer-box">
                <textarea
                    id="body"
                    name="body"
                    class="comment-composer-input"
                    rows="3"
                    placeholder="Write a comment… Use @username to mention someone."
                    required
                    maxlength="1000"
                    @error('body') aria-invalid="true" aria-describedby="body-error" @enderror
                >{{ old('body') }}</textarea>

                <div class="comment-composer-footer">
                    @auth
                        <p class="comment-form-as">Posting as <strong>{{ '@'.auth()->user()->username }}</strong></p>
                    @else
                        <label for="author_name" class="sr-only">Name (optional)</label>
                        <input
                            type="text"
                            id="author_name"
                            name="author_name"
                            class="comment-composer-name"
                            value="{{ old('author_name') }}"
                            placeholder="Name (optional)"
                            maxlength="50"
                            autocomplete="nickname"
                            @error('author_name') aria-invalid="true" aria-describedby="author-name-error" @enderror
                        >
                    @endauth
                    <button type="submit" class="btn btn-primary">Post comment</button>
                </div>
            </div>

            @error('author_name')
                <p class="form-error" id="author-name-error">{{ $message }}</p>
            @enderror
            @error('body')
                <p class="form-error" id="body-error">{{ $message }}</p>
            @enderror
        </form>
    @elseif (auth()->check())
        <div class="comment-restricted-notice" role="status">
            <span class="comment-restricted-notice-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="18" height="18">
                    <path d="M8 11V8a4 4 0 1 1 8 0v3" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="square"/>
                    <rect x="6" y="11" width="12" height="9" fill="none" stroke="currentColor" stroke-width="1.5"/>
                </svg>
            </span>
            <div class="comment-restricted-notice-content">
                <p class="comment-restricted-notice-title">Commenting disabled</p>
                <p class="comment-restricted-notice-text">Your account is restricted from posting comments. You can still browse images and like content.</p>
            </div>
        </div>
    @endif

    @if ($image->comments->isEmpty())
        <div class="comments-empty">
            <svg viewBox="0 0 24 24" width="28" height="28" aria-hidden="true" focusable="false">
                <path d="M4 5a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H9l-5 4V5Z" fill="none" stroke="currentColor" stroke-width="1.25" stroke-linejoin="round"/>
                <path d="M8 8.5h8M8 11.5h5" fill="none" stroke="currentColor" stroke-width="1.25" stroke-linecap="square"/>
            </svg>
            <p class="comments-empty-title">No comments yet</p>
            <p class="comments-empty-text">Be the first to share your thoughts.</p>
        </div>
    @else
        <ul class="comments-list">
            @foreach ($image->comments as $comment)
                @include('partials.comment-item', [
                    'comment' => $comment,
                    'image' => $image,
                    'commentLikedMap' => $commentLikedMap,
                    'commentLikersMap' => $commentLikersMap ?? [],
                    'canComment' => $canComment,
                ])
            @endforeach
        </ul>
    @endif
</section>
