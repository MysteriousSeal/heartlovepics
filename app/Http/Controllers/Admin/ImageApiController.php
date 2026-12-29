<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Image;
use App\Services\TagService;
use App\Support\HtmlSanitizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ImageApiController extends Controller
{
    private const PER_PAGE = 50;

    public function __construct(private TagService $tags) {}

    /**
     * Paginated listing of every post's details, newest first — same shape
     * as show(), 50 per page. Use ?page=N to move through the set.
     */
    public function index(): JsonResponse
    {
        $images = Image::query()
            ->with(['tags', 'artist', 'user', 'additionalImages'])
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE);

        return response()->json([
            'data' => $images->getCollection()->map(fn (Image $image) => $this->serialize($image)),
            'meta' => [
                'current_page' => $images->currentPage(),
                'last_page' => $images->lastPage(),
                'per_page' => $images->perPage(),
                'total' => $images->total(),
            ],
        ]);
    }

    /**
     * Looks up by numeric ID when the identifier is all digits, by slug
     * otherwise — so the same route works for either.
     */
    public function show(string $idOrSlug): JsonResponse
    {
        $image = ctype_digit($idOrSlug)
            ? Image::findOrFail($idOrSlug)
            : Image::where('slug', $idOrSlug)->firstOrFail();

        $image->load(['tags', 'artist', 'user', 'additionalImages']);

        return response()->json($this->serialize($image));
    }

    private function serialize(Image $image): array
    {
        return [
            'id' => $image->id,
            'slug' => $image->slug,
            'title' => $image->title,
            'description' => $image->description,
            'alt_text' => $image->alt_text,
            'meta_description' => $image->meta_description,
            'is_published' => $image->is_published,
            'is_private' => $image->is_private,
            'is_nsfw' => $image->is_nsfw,
            'media_type' => $image->media_type,
            'video_url' => $image->video_url ? url($image->video_url) : null,
            'video_status' => $image->video_status,
            'video_duration' => $image->video_duration,
            'is_nsfw_locked' => $image->is_nsfw_locked,
            'content_warning' => $image->content_warning,
            'artist_name' => $image->artist_name,
            'artist_links' => $image->artist ? [
                'deviantart_url' => $image->artist->deviantart_url,
                'furaffinity_url' => $image->artist->furaffinity_url,
                'patreon_url' => $image->artist->patreon_url,
                'subscribestar_url' => $image->artist->subscribestar_url,
                'x_url' => $image->artist->x_url,
                'pixiv_url' => $image->artist->pixiv_url,
            ] : null,
            'parody' => $image->parody,
            'tags' => $image->tags->pluck('name'),
            'user' => $image->user ? [
                'id' => $image->user->id,
                'username' => $image->user->username,
            ] : null,
            'url' => $image->direct_url,
            'thumbnail_url' => $image->thumbnail_direct_url,
            'width' => $image->width,
            'height' => $image->height,
            'file_extension' => $image->fileExtension(),
            'file_size' => $image->fileSize(),
            'views' => $image->views,
            'additional_images' => $image->additionalImages->map(fn ($file) => [
                'id' => $file->id,
                'url' => $file->direct_url,
            ]),
            'created_at' => $image->created_at,
            'updated_at' => $image->updated_at,
        ];
    }

    /**
     * Partial metadata update for a post — title, description, meta description, tags, artist
     * credit, NSFW flagging and privacy. Saving a privacy change moves the media
     * via the Image model. File replacement and draft publication remain separate.
     * Artist links live on the Artist record now (see ArtistApiController),
     * not per-post — this only sets which artist a post credits.
     */
    public function update(Request $request, Image $image): JsonResponse
    {
        $validated = $request->validate([
            // Changing the title regenerates the slug, as the admin edit form
            // does: the post's URL (and this endpoint's key) change with it.
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string'],
            'alt_text' => ['sometimes', 'nullable', 'string', 'max:125'],
            // Blank or null goes back to the automatic description.
            'meta_description' => ['sometimes', 'nullable', 'string', 'max:160'],
            'is_private' => ['sometimes', 'boolean'],
            'is_nsfw' => ['sometimes', 'boolean'],
            'content_warning' => ['sometimes', 'nullable', 'string', 'max:100'],
            'artist_name' => ['sometimes', 'nullable', 'string', 'max:100'],
            'parody' => ['sometimes', 'nullable', 'string', 'max:100'],
            'tags' => ['sometimes', 'array', 'max:10'],
            'tags.*' => ['string', 'max:50', 'regex:/^[\pL\pN\s\-]+$/u'],
        ]);

        if (array_key_exists('title', $validated)) {
            $validated['title'] = trim(preg_replace('/\s+/u', ' ', strip_tags($validated['title'])) ?? '');

            if ($validated['title'] === '') {
                throw ValidationException::withMessages([
                    'title' => 'The title has no text left once HTML is removed.',
                ]);
            }

            if ($validated['title'] !== $image->title) {
                $validated['slug'] = Image::generateUniqueSlug($validated['title'], $image->id);
            }
        }

        if (array_key_exists('description', $validated)) {
            $validated['description'] = HtmlSanitizer::clean($validated['description']);
        }

        $tags = $validated['tags'] ?? null;
        unset($validated['tags']);

        if ($validated !== []) {
            $image->forceFill($validated)->save();
        }

        if ($tags !== null) {
            $this->tags->syncForImage($image, $tags);
        }

        $image->refresh()->load(['tags', 'artist']);

        return response()->json([
            'id' => $image->id,
            'slug' => $image->slug,
            'title' => $image->title,
            'description' => $image->description,
            'alt_text' => $image->alt_text,
            'meta_description' => $image->meta_description,
            'is_private' => $image->is_private,
            'is_nsfw' => $image->is_nsfw,
            'media_type' => $image->media_type,
            'video_url' => $image->video_url ? url($image->video_url) : null,
            'video_status' => $image->video_status,
            'video_duration' => $image->video_duration,
            'content_warning' => $image->content_warning,
            'artist_name' => $image->artist_name,
            'artist_links' => $image->artist ? [
                'deviantart_url' => $image->artist->deviantart_url,
                'furaffinity_url' => $image->artist->furaffinity_url,
                'patreon_url' => $image->artist->patreon_url,
                'subscribestar_url' => $image->artist->subscribestar_url,
                'x_url' => $image->artist->x_url,
                'pixiv_url' => $image->artist->pixiv_url,
            ] : null,
            'parody' => $image->parody,
            'tags' => $image->tags->pluck('name'),
        ]);
    }
}
