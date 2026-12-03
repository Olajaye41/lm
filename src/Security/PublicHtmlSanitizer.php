<?php

namespace App\Security;

use DOMDocument;
use DOMElement;
use DOMNode;

final class PublicHtmlSanitizer
{
    private const ALLOWED_TAGS = '<p><br><h1><h2><h3><h4><h5><h6><ul><ol><li><strong><b><em><i><u><blockquote><pre><code><a><img><div><span><table><thead><tbody><tfoot><tr><th><td><hr>';
    private const ALLOWED_ATTRIBUTES = ['href', 'src', 'alt', 'title', 'class', 'target', 'rel', 'width', 'height', 'colspan', 'rowspan'];

    public static function sanitize(?string $html): string
    {
        $html = (string)$html;
        if ($html === '') {
            return '';
        }

        if (!class_exists(DOMDocument::class)) {
            return self::fallback($html);
        }

        $document = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $loaded = $document->loadHTML(
            '<?xml encoding="UTF-8"><body>' . $html . '</body>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        if (!$loaded) {
            return self::fallback($html);
        }

        foreach (['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'meta', 'link', 'base', 'svg', 'math'] as $tag) {
            $nodes = [];
            foreach ($document->getElementsByTagName($tag) as $node) {
                $nodes[] = $node;
            }
            foreach ($nodes as $node) {
                $node->parentNode?->removeChild($node);
            }
        }

        self::cleanNode($document);

        $body = $document->getElementsByTagName('body')->item(0);
        $output = '';
        if ($body) {
            foreach ($body->childNodes as $child) {
                $output .= $document->saveHTML($child);
            }
        }

        return strip_tags($output, self::ALLOWED_TAGS);
    }

    private static function cleanNode(DOMNode $node): void
    {
        if ($node instanceof DOMElement) {
            $remove = [];
            foreach ($node->attributes as $attribute) {
                $name = strtolower($attribute->name);
                if (str_starts_with($name, 'on') || !in_array($name, self::ALLOWED_ATTRIBUTES, true)) {
                    $remove[] = $attribute->name;
                    continue;
                }

                if (($name === 'href' || $name === 'src') && !self::isSafeUrl($attribute->value)) {
                    $remove[] = $attribute->name;
                }
            }
            foreach ($remove as $attribute) {
                $node->removeAttribute($attribute);
            }

            if (strtolower($node->tagName) === 'a' && $node->getAttribute('target') === '_blank') {
                $node->setAttribute('rel', 'noopener noreferrer');
            }
        }

        foreach ($node->childNodes as $child) {
            self::cleanNode($child);
        }
    }

    private static function isSafeUrl(string $url): bool
    {
        $decoded = trim(html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if ($decoded === '' || str_starts_with($decoded, '/') || str_starts_with($decoded, '#')) {
            return true;
        }

        $scheme = strtolower((string)parse_url($decoded, PHP_URL_SCHEME));
        return in_array($scheme, ['http', 'https', 'mailto'], true);
    }

    private static function fallback(string $html): string
    {
        $html = preg_replace('#<(script|style|iframe|object|embed|form|svg|math)\b[^>]*>.*?</\1>#is', '', $html) ?? '';
        $html = preg_replace('/\s+on[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html) ?? '';
        $html = preg_replace('/\s+(href|src)\s*=\s*(["\'])\s*(?:javascript|data):.*?\2/i', '', $html) ?? '';
        return strip_tags($html, self::ALLOWED_TAGS);
    }
}
