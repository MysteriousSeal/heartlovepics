<?php

namespace Tests\Feature;

use App\Support\HtmlSanitizer;
use Tests\TestCase;

class HtmlSanitizerLinkTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'https://heartlovepics.com']);
    }

    public function test_site_relative_links_are_followable(): void
    {
        $html = HtmlSanitizer::clean('<p><a href="/tags/big-tits" rel="nofollow">big tits</a></p>');

        $this->assertSame('<p><a href="/tags/big-tits">big tits</a></p>', $html);
    }

    public function test_absolute_links_to_own_host_are_followable(): void
    {
        foreach (['https://heartlovepics.com/tags/x', 'https://www.heartlovepics.com/tags/x'] as $href) {
            $this->assertStringNotContainsString('rel=', HtmlSanitizer::clean('<a href="'.$href.'">x</a>'));
        }
    }

    public function test_external_links_stay_nofollow(): void
    {
        foreach ([
            'https://example.com/',
            '//example.com/',
            '/\\example.com/',
            'https://heartlovepics.com.evil.com/',
            'mailto:a@example.com',
        ] as $href) {
            $this->assertStringContainsString(
                'rel="noopener noreferrer nofollow"',
                HtmlSanitizer::clean('<a href="'.$href.'">x</a>'),
                $href
            );
        }
    }
}
