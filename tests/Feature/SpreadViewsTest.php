<?php

namespace Tests\Feature;

use App\Console\Commands\SpreadViews;
use App\Models\Image;
use App\Models\ImageViewEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PDO;
use Tests\TestCase;

class SpreadViewsTest extends TestCase
{
    use RefreshDatabase;

    private string $backup;

    protected function setUp(): void
    {
        parent::setUp();

        $this->backup = tempnam(sys_get_temp_dir(), 'backup');
    }

    protected function tearDown(): void
    {
        unlink($this->backup);

        parent::tearDown();
    }

    /** @param  array<int, int>  $views  image id => views in the backup */
    private function makeBackup(array $views): void
    {
        $pdo = new PDO("sqlite:{$this->backup}");
        $pdo->exec('create table images (id integer primary key, views integer); create table image_view_events (id integer primary key, image_id integer)');
        $pdo->exec('insert into image_view_events values (50, 1)');
        foreach ($views as $id => $count) {
            $pdo->exec("insert into images values ({$id}, {$count})");
        }
    }

    private function makeImage(int $id, int $views): void
    {
        (new Image)->forceFill([
            'id' => $id, 'title' => "Post {$id}", 'slug' => "post-{$id}", 'file_path' => "images/{$id}.webp",
            'is_published' => true, 'views' => $views, 'updated_at' => '2026-01-01 00:00:00',
        ])->save();
    }

    private function views(): array
    {
        return Image::orderBy('id')->pluck('views', 'id')->all();
    }

    public function test_restores_the_real_order_and_counts_views_since_the_backup(): void
    {
        $before = [1 => 900, 2 => 3000, 3 => 40, 4 => 40, 5 => 3];
        $this->makeBackup($before);
        foreach ([1 => 100, 2 => 100, 3 => 38, 4 => 39, 5 => 3, 6 => 2] as $id => $views) {
            $this->makeImage($id, $views);
        }
        ImageViewEvent::query()->insert(['id' => 50, 'image_id' => 3]); // already in the backup
        ImageViewEvent::query()->insert(['id' => 51, 'image_id' => 4]); // recorded since

        $this->artisan('engagement:spread-views', ['backup' => $this->backup])->expectsOutputToContain('Preview only')->assertSuccessful();
        $this->assertSame(100, $this->views()[2]);

        $expected = [1 => 250, 2 => 250, 3 => 40, 4 => 41, 5 => 3, 6 => 2];
        foreach (range(1, 2) as $run) {
            $this->artisan('engagement:spread-views', ['backup' => $this->backup, '--force' => true])->assertSuccessful();
            $this->assertSame($expected, $this->views(), "run {$run}");
        }
        $this->assertSame('2026-01-01', Image::find(1)->updated_at->toDateString());
    }

    public function test_stops_without_a_backup(): void
    {
        $this->makeImage(1, 100);

        $this->artisan('engagement:spread-views', ['backup' => '/nowhere/backup.sqlite', '--force' => true])
            ->expectsOutputToContain('There is no backup')->assertFailed();
        $this->assertSame([1 => 100], $this->views());
    }

    public function test_at_most_four_posts_share_a_number_when_views_allow_it(): void
    {
        $real = array_combine(range(1, 955), array_map(fn (int $i) => 300 + $i, range(1, 955)));
        $spread = SpreadViews::spread($real);

        $this->assertSame(4, max(array_count_values($spread)));
        $this->assertSame(250, max($spread));
        $this->assertGreaterThanOrEqual(10, min($spread));

        $more = SpreadViews::spread(array_fill(1, 1200, 5000));
        $this->assertSame([309, 10, 4], [max($more), min($more), max(array_count_values($more))]);
    }

    public function test_never_adds_views_and_keeps_the_order(): void
    {
        mt_srand(7);
        foreach ([[0, 30], [5, 120], [0, 4000]] as [$low, $high]) {
            $real = [];
            foreach (range(1, 955) as $id) {
                $real[$id] = mt_rand($low, mt_rand($low, $high));
            }
            $spread = SpreadViews::spread($real);

            $this->assertCount(955, $spread);
            arsort($real);
            $previous = PHP_INT_MAX;
            foreach ($real as $id => $views) {
                $this->assertLessThanOrEqual(min($views, $previous), $spread[$id]);
                $this->assertGreaterThanOrEqual(min($views, 10), $spread[$id]);
                $previous = $spread[$id];
            }
        }
    }
}
