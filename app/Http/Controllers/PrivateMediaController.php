<?php

namespace App\Http\Controllers;

use App\Models\Image;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PrivateMediaController extends Controller
{
    public function __invoke(Request $request, Image $image, string $path): BinaryFileResponse
    {
        abort_unless($image->is_private && $image->isVisibleTo($request->user()), 404);

        $main = [$image->file_path, $image->thumbnail_path, $image->video_path, $image->video_preview_path];
        if (! in_array($path, $main, true)) {
            abort_unless($image->additionalImages()
                ->where(fn ($query) => $query->where('file_path', $path)->orWhere('thumbnail_path', $path))
                ->exists(), 404);
        }

        $disk = Storage::disk($image->mediaDisk());
        abort_unless($disk->exists($path), 404);

        $response = response()->file($disk->path($path));
        $response->headers->set('Cache-Control', 'private, no-store');
        $response->headers->set('X-Robots-Tag', 'noindex, noarchive');

        return $response;
    }

    // Existing public files bypass PHP. Missing files would hit Laravel's signed storage route.
    public function missing(): never
    {
        abort(404);
    }
}
