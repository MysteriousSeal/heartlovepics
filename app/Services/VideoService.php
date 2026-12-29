<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Video posts: probe an upload, take a poster frame for the gallery, and
 * transcode to a web-safe MP4 (H.264/AAC, max 1920px, faststart, metadata
 * stripped). Needs ffmpeg/ffprobe on the server.
 */
class VideoService
{
    public const MAX_KILOBYTES = 102400; // 100 MB

    public const MIMES = ['mp4', 'mov', 'webm', 'mkv', 'm4v'];

    private const SOURCE_DIRECTORY = 'video-uploads';

    private const VIDEO_DIRECTORY = 'videos';

    private const MAX_DIMENSION = 1920;

    private const PREVIEW_DIRECTORY = 'videos/previews';

    /** Gallery loop: the first seconds, silent, sized for a gallery card. */
    public const PREVIEW_SECONDS = 5;

    private const PREVIEW_WIDTH = 480;

    public function __construct(private ImageConversionService $images) {}

    /** Keep the original privately until the background job converts it. */
    public function storeSource(UploadedFile $file): string
    {
        $extension = strtolower($file->getClientOriginalExtension()) ?: 'bin';
        $name = Str::uuid().'.'.preg_replace('/[^a-z0-9]/', '', $extension);

        $path = Storage::disk('local')->putFileAs(self::SOURCE_DIRECTORY, $file, $name);
        $absolute = Storage::disk('local')->path($path);

        // The website (e.g. www-data) saves this file, but the scheduled queue
        // worker may run as another server user. The private disk would make it
        // owner-only, so the worker couldn't read it ("Permission denied") or
        // delete it after converting. Readable file, open staging folder; the
        // folder is outside the web root and the file is removed once converted.
        @chmod(dirname($absolute), 0777);
        @chmod($absolute, 0644);

        return $path;
    }

    /** @return array{duration: int, has_video: bool} */
    public function probe(string $absolutePath): array
    {
        $result = Process::timeout(60)->run([
            $this->binary('ffprobe'), '-v', 'error',
            '-show_entries', 'stream=codec_type:format=duration',
            '-of', 'json', $absolutePath,
        ]);

        if (! $result->successful()) {
            throw new RuntimeException('This file could not be read as a video.');
        }

        $data = json_decode($result->output(), true) ?: [];
        $hasVideo = collect($data['streams'] ?? [])->contains(fn ($stream) => ($stream['codec_type'] ?? null) === 'video');

        return [
            'duration' => (int) round((float) ($data['format']['duration'] ?? 0)),
            'has_video' => $hasVideo,
        ];
    }

    /**
     * A frame a moment in (skips black first frames), stored like an uploaded
     * image: full WebP + thumbnail, with the real (rotation-corrected) size.
     *
     * @return array{path: string, thumbnail_path: string, width: int, height: int}
     */
    public function makePoster(string $absolutePath, int $duration, string $disk = 'public'): array
    {
        $at = $duration >= 2 ? min(1.0, $duration * 0.1) : 0;
        $frame = tempnam(sys_get_temp_dir(), 'poster').'.png';

        try {
            $result = Process::timeout(120)->run([
                $this->binary('ffmpeg'), '-y', '-v', 'error',
                '-ss', (string) $at, '-i', $absolutePath,
                '-frames:v', '1', $frame,
            ]);

            if (! $result->successful() || ! is_file($frame) || filesize($frame) === 0) {
                throw new RuntimeException('Could not read a frame from this video.');
            }

            return $this->images->onDisk($disk)->storeAsWebp(new UploadedFile($frame, 'poster.png', 'image/png', null, true));
        } finally {
            @unlink($frame);
        }
    }

    /** @return array{path: string} Path on the selected disk. */
    public function transcode(string $sourceAbsolutePath, string $disk = 'public'): array
    {
        Storage::disk($disk)->makeDirectory(self::VIDEO_DIRECTORY);
        $path = self::VIDEO_DIRECTORY.'/'.Str::uuid().'.mp4';
        $target = Storage::disk($disk)->path($path);
        $max = self::MAX_DIMENSION;

        $result = Process::timeout(1800)->run([
            $this->binary('ffmpeg'), '-y', '-v', 'error',
            '-i', $sourceAbsolutePath,
            '-map', '0:v:0', '-map', '0:a:0?',
            // Fit inside max×max keeping the aspect ratio, even dimensions for H.264.
            '-vf', "scale=w='if(gt(iw,ih),min({$max},iw),-2)':h='if(gt(iw,ih),-2,min({$max},ih))',scale=trunc(iw/2)*2:trunc(ih/2)*2",
            '-c:v', 'libx264', '-preset', 'veryfast', '-crf', '23', '-pix_fmt', 'yuv420p',
            '-c:a', 'aac', '-b:a', '128k',
            '-movflags', '+faststart',
            '-map_metadata', '-1',
            $target,
        ]);

        if (! $result->successful() || ! is_file($target) || filesize($target) === 0) {
            @unlink($target);

            throw new RuntimeException('Video conversion failed: '.Str::limit(trim($result->errorOutput()), 500));
        }

        return ['path' => $path];
    }

    /**
     * A tiny silent loop of the first PREVIEW_SECONDS for gallery cards, cut
     * from the converted MP4 (already upright and web-safe).
     *
     * @return array{path: string} Path on the selected disk.
     */
    public function makePreview(string $videoAbsolutePath, string $disk = 'public'): array
    {
        Storage::disk($disk)->makeDirectory(self::PREVIEW_DIRECTORY);
        $path = self::PREVIEW_DIRECTORY.'/'.Str::uuid().'.mp4';
        $target = Storage::disk($disk)->path($path);
        $width = self::PREVIEW_WIDTH;

        $result = Process::timeout(300)->run([
            $this->binary('ffmpeg'), '-y', '-v', 'error',
            '-i', $videoAbsolutePath,
            '-t', (string) self::PREVIEW_SECONDS,
            '-map', '0:v:0', '-an',
            // Never upscale; even dimensions for H.264.
            '-vf', "scale='min({$width},iw)':-2,scale=trunc(iw/2)*2:trunc(ih/2)*2,fps=30",
            '-c:v', 'libx264', '-preset', 'veryfast', '-crf', '28', '-pix_fmt', 'yuv420p',
            '-profile:v', 'main',
            '-movflags', '+faststart',
            '-map_metadata', '-1',
            $target,
        ]);

        if (! $result->successful() || ! is_file($target) || filesize($target) === 0) {
            @unlink($target);

            throw new RuntimeException('Preview clip failed: '.Str::limit(trim($result->errorOutput()), 500));
        }

        return ['path' => $path];
    }

    public function sourceAbsolutePath(string $sourcePath): string
    {
        return Storage::disk('local')->path($sourcePath);
    }

    public function deleteSource(?string $sourcePath): void
    {
        if ($sourcePath) {
            Storage::disk('local')->delete($sourcePath);
        }
    }

    /** Configured path, else the usual install locations, else rely on PATH. */
    private function binary(string $name): string
    {
        $configured = config("services.{$name}.binary");

        if ($configured) {
            return $configured;
        }

        foreach (['/usr/bin/', '/usr/local/bin/', '/opt/homebrew/bin/'] as $directory) {
            if (is_executable($directory.$name)) {
                return $directory.$name;
            }
        }

        return $name;
    }
}
