<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Browsers keep scripts and styles for 30 days, so each address needs a version
 * that changes with the file; otherwise a release leaves visitors on old code.
 */
class VersionedAssetsTest extends TestCase
{
    public function test_every_script_and_stylesheet_has_a_version(): void
    {
        $checked = 0;

        foreach (File::allFiles(resource_path('views')) as $view) {
            preg_match_all("/asset\(\s*['\"]([^'\"]+\.(?:js|css))['\"]\s*\)\s*\}\}(.{0,200})/s", $view->getContents(), $matches, PREG_SET_ORDER);

            foreach ($matches as [, $path, $after]) {
                $this->assertFileExists(public_path($path), $view->getRelativePathname());
                $this->assertStringStartsWith("?v={{ filemtime(public_path('{$path}')) }}", $after, "{$path} in {$view->getRelativePathname()}");
                $checked++;
            }
        }

        $this->assertGreaterThan(40, $checked);
    }
}
