<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

class HtmlSanitizer
{
    /** @var list<string> */
    private const ALLOWED_TAGS = [
        'p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'strike',
        'a', 'ul', 'ol', 'li', 'h2', 'h3', 'h4', 'blockquote',
        'span', 'div', 'pre', 'code',
    ];

    /** @var list<string> */
    private const ALLOWED_ATTRIBUTES = [
        'href', 'title', 'target', 'rel', 'class',
    ];

    public static function clean(?string $html): ?string
    {
        if ($html === null) {
            return null;
        }

        $html = trim($html);

        if ($html === '' || self::isEmpty($html)) {
            return null;
        }

        // Quill paste often inserts &nbsp; between words, which prevents wrapping.
        $html = str_replace(["\xc2\xa0", '&nbsp;', '&#160;', '&#xA0;'], ' ', $html);
        $html = preg_replace('/ {2,}/', ' ', $html) ?? $html;

        $document = new DOMDocument('1.0', 'UTF-8');
        $internalErrors = libxml_use_internal_errors(true);

        $wrapped = '<?xml encoding="UTF-8"><div id="sanitize-root">'.$html.'</div>';
        $document->loadHTML($wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);

        libxml_clear_errors();
        libxml_use_internal_errors($internalErrors);

        $root = $document->getElementById('sanitize-root');

        if (! $root) {
            return null;
        }

        self::sanitizeNode($root);

        $clean = '';

        foreach ($root->childNodes as $child) {
            $clean .= $document->saveHTML($child);
        }

        $clean = trim($clean);

        return self::isEmpty($clean) ? null : $clean;
    }

    public static function toPlainText(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        // Separate block elements so "<p>One.</p><p>Two.</p>" reads "One. Two.",
        // not "One.Two." — this text feeds meta descriptions and card excerpts.
        $html = preg_replace('#<br\b[^>]*>|</(?:p|div|li|h[1-6]|blockquote|ul|ol|tr|td|th)\s*>#i', '$0 ', $html) ?? $html;

        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = str_replace("\xc2\xa0", ' ', $text);
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;

        return trim($text);
    }

    public static function isEmpty(?string $html): bool
    {
        return self::toPlainText($html) === '';
    }

    private static function sanitizeNode(DOMNode $node): void
    {
        if (! $node->hasChildNodes()) {
            return;
        }

        $children = [];

        foreach ($node->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if ($child->nodeType === XML_TEXT_NODE) {
                continue;
            }

            if ($child->nodeType === XML_COMMENT_NODE) {
                $child->parentNode?->removeChild($child);

                continue;
            }

            if (! $child instanceof DOMElement) {
                $child->parentNode?->removeChild($child);

                continue;
            }

            $tag = strtolower($child->tagName);

            if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'textarea', 'select'], true)) {
                $child->parentNode?->removeChild($child);

                continue;
            }

            if (! in_array($tag, self::ALLOWED_TAGS, true)) {
                self::sanitizeNode($child);
                self::unwrapNode($child);

                continue;
            }

            self::sanitizeAttributes($child, $tag);
            self::sanitizeNode($child);
        }
    }

    private static function sanitizeAttributes(DOMElement $element, string $tag): void
    {
        $toRemove = [];

        foreach ($element->attributes ?? [] as $attribute) {
            $name = strtolower($attribute->name);

            if (! in_array($name, self::ALLOWED_ATTRIBUTES, true)) {
                $toRemove[] = $attribute->name;

                continue;
            }

            if ($name === 'href') {
                $href = trim($attribute->value);

                if ($href === '' || preg_match('/^\s*javascript:/i', $href) || preg_match('/^\s*data:/i', $href)) {
                    $toRemove[] = $attribute->name;

                    continue;
                }

                if (! preg_match('#^(https?://|/|\#|mailto:)#i', $href)) {
                    $toRemove[] = $attribute->name;
                }
            }

            if ($name === 'class' && ! str_starts_with($attribute->value, 'ql-')) {
                $toRemove[] = $attribute->name;
            }
        }

        foreach ($toRemove as $name) {
            $element->removeAttribute($name);
        }

        if ($tag === 'a' && $element->hasAttribute('href')) {
            // Links to our own pages (e.g. tag links in descriptions) stay
            // followable so they pass ranking signals; anything external is
            // still nofollow/noopener.
            if (self::isInternalHref($element->getAttribute('href'))) {
                $element->removeAttribute('rel');
            } else {
                $element->setAttribute('rel', 'noopener noreferrer nofollow');
            }

            if ($element->getAttribute('target') === '_blank') {
                $element->setAttribute('target', '_blank');
            }
        }
    }

    /**
     * Site-relative paths ("/tags/x", "#top") and absolute URLs on the app's
     * own host. Protocol-relative ("//host") and backslash tricks ("/\host")
     * count as external.
     */
    private static function isInternalHref(string $href): bool
    {
        $href = trim($href);

        if (str_starts_with($href, '#')) {
            return true;
        }

        if (str_starts_with($href, '/')) {
            return ! preg_match('#^/[/\\\\]#', $href);
        }

        if (! preg_match('#^https?://#i', $href)) {
            return false;
        }

        $host = strtolower((string) parse_url($href, PHP_URL_HOST));
        $appHost = strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST));

        if ($host === '' || $appHost === '') {
            return false;
        }

        return $host === $appHost || $host === 'www.'.$appHost || 'www.'.$host === $appHost;
    }

    private static function unwrapNode(DOMElement $element): void
    {
        $parent = $element->parentNode;

        if (! $parent) {
            return;
        }

        while ($element->firstChild) {
            $parent->insertBefore($element->firstChild, $element);
        }

        $parent->removeChild($element);
    }
}