<?php

namespace Tests\Feature;

use App\Models\Image;
use App\Models\User;
use App\Services\VideoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VideoUploadTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();

        $ffmpeg = collect(['/usr/bin/ffmpeg', '/usr/local/bin/ffmpeg', '/opt/homebrew/bin/ffmpeg'])->first(fn ($p) => is_executable($p));

        if (! $ffmpeg) {
            $this->markTestSkipped('ffmpeg is not installed.');
        }

        Storage::fake('public');
        Storage::fake('private-posts');
        Storage::fake('local');

        $this->admin = User::factory()->create(['username' => 'boss']);
        $this->admin->forceFill(['is_admin' => true])->save();

        $this->dir = sys_get_temp_dir().'/hlp-video-test-'.uniqid();
        mkdir($this->dir);

        Process::run([$ffmpeg, '-v', 'error', '-y', '-f', 'lavfi', '-i', 'testsrc2=size=640x360:rate=25', '-f', 'lavfi', '-i', 'sine=frequency=440', '-t', '3', '-c:v', 'libx264', '-pix_fmt', 'yuv420p', '-c:a', 'aac', $this->dir.'/clip.mov'])->throw();
    }

    protected function tearDown(): void
    {
        if (isset($this->dir)) {
            array_map('unlink', glob($this->dir.'/*') ?: []);
            @rmdir($this->dir);
        }

        parent::tearDown();
    }

    private function upload(array $extra = [])
    {
        return $this->actingAs($this->admin)->post('/profile/upload', [
            'title' => 'My first clip',
            'video' => new UploadedFile($this->dir.'/clip.mov', 'clip.mov', 'video/quicktime', null, true),
            'publish_action' => 'publish',
            ...$extra,
        ], ['Accept' => 'application/json']);
    }

    public function test_uploading_a_video_makes_a_poster_and_a_web_mp4(): void
    {
        $this->upload()->assertOk();

        $image = Image::firstOrFail();

        // Queue is sync in tests, so conversion has already run.
        $this->assertTrue($image->isVideo());
        $this->assertSame(Image::VIDEO_READY, $image->video_status);
        $this->assertSame(3, $image->video_duration);
        $this->assertSame([640, 360], [$image->width, $image->height]);
        Storage::disk('public')->assertExists($image->file_path);
        Storage::disk('public')->assertExists($image->thumbnail_path);
        Storage::disk('public')->assertExists($image->video_path);
        $this->assertStringEndsWith('.mp4', $image->video_path);
        $this->assertNull($image->video_source_path);
        $this->assertSame([], Storage::disk('local')->allFiles('video-uploads'));

        $html = $this->get('/images/'.$image->slug)->assertOk()->getContent();
        $this->assertMatchesRegularExpression('#<video\s+id="image-detail-video"\s+src="/storage/'.preg_quote($image->video_path, '#').'"#', $html);
        $this->assertStringContainsString('muted', $html);
        $this->assertMatchesRegularExpression('/\sautoplay\s/', $html);

        $this->get('/')->assertSee('Video · 0:03')->assertSee('masonry-card-play', false);
    }

    public function test_private_video_and_preview_follow_visibility_changes(): void
    {
        $this->upload(['is_private' => 1])->assertOk();
        $image = Image::firstOrFail();
        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->assertStringEndsWith('/view', $image->video_url);
        $this->assertStringEndsWith('/view', $image->video_preview_url);
        $this->get($image->video_url, ['Range' => 'bytes=0-9'])->assertStatus(206);
        $this->get($image->video_preview_url)->assertOk();
        $image->update(['is_private' => false]);
        $paths = [$image->file_path, $image->thumbnail_path, $image->video_path, $image->video_preview_path];
        Storage::disk('public')->assertExists($paths);
        $image->update(['is_private' => true]);
        Storage::disk('public')->assertMissing($paths);
        Storage::disk('private-posts')->assertExists($paths);
    }

    public function test_a_short_silent_gallery_loop_is_made(): void
    {
        $this->upload()->assertOk();

        $image = Image::firstOrFail();

        Storage::disk('public')->assertExists($image->video_preview_path);
        $clip = Storage::disk('public')->path($image->video_preview_path);
        $probe = json_decode((string) shell_exec('ffprobe -v error -show_entries stream=codec_type,width:format=duration -of json '.escapeshellarg($clip)), true);

        $this->assertSame(['video'], array_column($probe['streams'], 'codec_type'), 'The loop has no sound track.');
        $this->assertLessThanOrEqual(480, $probe['streams'][0]['width']);
        $this->assertLessThanOrEqual(VideoService::PREVIEW_SECONDS + 0.1, (float) $probe['format']['duration']);

        // The card carries it without a src: video-previews.js loads it on demand.
        $this->get('/')->assertSee('data-preview-src="/storage/'.$image->video_preview_path.'"', false);
    }

    public function test_the_backfill_command_makes_missing_loops(): void
    {
        $this->upload()->assertOk();

        $image = Image::firstOrFail();
        Storage::disk('public')->delete($image->video_preview_path);
        $image->forceFill(['video_preview_path' => null])->save();

        $this->artisan('videos:previews')->assertSuccessful();

        Storage::disk('public')->assertExists($image->fresh()->video_preview_path);
    }

    public function test_adult_video_does_not_autoplay_until_confirmed(): void
    {
        $this->upload(['is_nsfw' => '1'])->assertOk();
        $image = Image::firstOrFail();

        $html = $this->get('/images/'.$image->slug)->getContent();
        $this->assertStringContainsString('image-detail-video is-nsfw', $html);
        $this->assertDoesNotMatchRegularExpression('/\sautoplay\s/', $html);
    }

    public function test_a_video_post_cannot_include_images(): void
    {
        $this->upload([
            'additional_images' => [UploadedFile::fake()->image('extra.png')],
        ])->assertUnprocessable()->assertJsonValidationErrors('video');

        $this->assertSame(0, Image::count());
    }

    public function test_a_file_that_is_not_a_video_is_refused(): void
    {
        file_put_contents($this->dir.'/fake.mp4', 'not a video at all');

        $this->actingAs($this->admin)->post('/profile/upload', [
            'title' => 'Fake',
            'video' => new UploadedFile($this->dir.'/fake.mp4', 'fake.mp4', 'video/mp4', null, true),
        ], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('video');

        $this->assertSame(0, Image::count());
        $this->assertSame([], Storage::disk('local')->allFiles('video-uploads'));
    }

    public function test_video_posts_cannot_get_images_on_edit(): void
    {
        $this->upload()->assertOk();
        $image = Image::firstOrFail();

        $this->actingAs($this->admin)->put('/profile/images/'.$image->id, [
            'title' => 'Renamed',
            'image' => UploadedFile::fake()->image('cover.png'),
        ], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('image');

        $this->assertSame('My first clip', $image->fresh()->title);
    }

    public function test_a_file_over_the_server_limit_gets_a_clear_message(): void
    {
        // PHP marks the file as failed (UPLOAD_ERR_INI_SIZE) before Laravel sees it.
        $tooBig = new UploadedFile($this->dir.'/clip.mov', 'holiday.mp4', 'video/mp4', UPLOAD_ERR_INI_SIZE, true);

        $this->actingAs($this->admin)->post('/profile/upload', [
            'title' => 'Too big',
            'video' => $tooBig,
        ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.video.0', fn ($message) => str_contains($message, '"holiday.mp4" is larger than this server accepts'));
    }

    public function test_the_original_upload_is_readable_by_the_queue_worker_user(): void
    {
        // The worker may run as a different server user than the website.
        $path = app(VideoService::class)->storeSource(
            new UploadedFile($this->dir.'/clip.mov', 'clip.mov', 'video/quicktime', null, true),
        );
        $absolute = Storage::disk('local')->path($path);

        $this->assertSame('0644', substr(sprintf('%o', fileperms($absolute)), -4));
        $this->assertSame('0777', substr(sprintf('%o', fileperms(dirname($absolute))), -4));
    }
}
