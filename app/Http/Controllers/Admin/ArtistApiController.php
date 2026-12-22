<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Artist;
use App\Models\Image;
use App\Support\HtmlSanitizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ArtistApiController extends Controller
{
    /** An artist's info; 404 if there is no artist record under that name. */
    public function show(string $name): JsonResponse
    {
        $artist = Artist::query()->where('name', trim($name))->firstOrFail();

        return response()->json($this->present($artist));
    }

    /**
     * Upsert by name — creates the artist record if it doesn't exist yet.
     * Accepts description (HTML, sanitized like the admin form), a new name
     * (posts crediting the old name follow) and the three profile links.
     */
    public function update(Request $request, string $name): JsonResponse
    {
        $artist = Artist::query()->firstOrNew(['name' => trim($name)]);

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:100', Rule::unique('artists', 'name')->ignore($artist->id)],
            'description' => ['sometimes', 'nullable', 'string', 'max:20000'],
            'deviantart_url' => ['sometimes', 'nullable', 'url', 'max:255'],
            'furaffinity_url' => ['sometimes', 'nullable', 'url', 'max:255'],
            'patreon_url' => ['sometimes', 'nullable', 'url', 'max:255'],
            'subscribestar_url' => ['sometimes', 'nullable', 'url', 'max:255'],
            'x_url' => ['sometimes', 'nullable', 'url', 'max:255'],
            'pixiv_url' => ['sometimes', 'nullable', 'url', 'max:255'],
        ]);

        if (array_key_exists('name', $validated)) {
            $validated['name'] = trim(preg_replace('/\s+/u', ' ', strip_tags($validated['name'])));

            if ($validated['name'] === '') {
                return response()->json([
                    'message' => 'The name field is required.',
                    'errors' => ['name' => ['The name field is required.']],
                ], 422);
            }
        }

        if (array_key_exists('description', $validated)) {
            $validated['description'] = HtmlSanitizer::isEmpty($validated['description'])
                ? null
                : HtmlSanitizer::clean($validated['description']);
        }

        $oldName = $artist->name;

        DB::transaction(function () use ($artist, $validated, $oldName) {
            $artist->forceFill($validated)->save();

            // Posts credit the artist by name, so a rename carries them along.
            if ($artist->wasChanged('name')) {
                Image::withTrashed()->where('artist_name', $oldName)->update(['artist_name' => $artist->name]);
            }
        });

        return response()->json($this->present($artist->fresh()));
    }

    private function present(Artist $artist): array
    {
        return [
            'id' => $artist->id,
            'name' => $artist->name,
            'description' => $artist->description,
            'deviantart_url' => $artist->deviantart_url,
            'furaffinity_url' => $artist->furaffinity_url,
            'patreon_url' => $artist->patreon_url,
            'subscribestar_url' => $artist->subscribestar_url,
            'x_url' => $artist->x_url,
            'pixiv_url' => $artist->pixiv_url,
            'avatar_url' => $artist->avatar_url ? url($artist->avatar_url) : null,
            'post_count' => Image::query()->where('artist_name', $artist->name)->count(),
            'url' => route('gallery.artist', $artist->name),
        ];
    }
}
