<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;
use RuntimeException;

class MessageContent
{
    private const ALLOWED_TAGS = [
        'a', 'b', 'blockquote', 'br', 'code', 'del', 'div', 'em', 'h1',
        'h2', 'h3', 'h4', 'h5', 'h6', 'i', 'li', 'ol', 'p', 'pre',
        's', 'span', 'strike', 'strong', 'sub', 'sup', 'u', 'ul',
    ];

    private const DROP_CONTENT_TAGS = [
        'iframe', 'math', 'noscript', 'object', 'script', 'style', 'svg', 'template',
    ];

    public function sanitize(string $content): string
    {
        if ($content === '') {
            return '';
        }

        $document = new DOMDocument('1.0', 'UTF-8');
        $previousErrorSetting = libxml_use_internal_errors(true);

        try {
            $loaded = $document->loadHTML(
                '<!doctype html><html><head><meta charset="utf-8"></head><body>'.$content.'</body></html>',
                LIBXML_HTML_NODEFDTD | LIBXML_NONET
            );
            if (! $loaded || ! $document->documentElement) {
                throw new RuntimeException('Unable to parse message content.');
            }

            $safeContent = '';
            foreach ($document->childNodes as $child) {
                $safeContent .= $this->sanitizeNode($child);
            }

            return $safeContent;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousErrorSetting);
        }
    }

    public function isEmpty(string $content): bool
    {
        $text = html_entity_decode(strip_tags($content), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/[\s\p{Z}\x{200B}-\x{200D}\x{FEFF}]+/u', '', $text);

        return $text === '';
    }

    public function exceedsLength(string $content, int $limit = 5000): bool
    {
        $text = html_entity_decode(strip_tags($content), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return mb_strlen($text, 'UTF-8') > $limit;
    }

    private function sanitizeNode(DOMNode $node): string
    {
        if ($node->nodeType === XML_TEXT_NODE) {
            return htmlspecialchars($node->nodeValue ?? '', ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
        }

        if (! $node instanceof DOMElement) {
            $content = '';
            foreach ($node->childNodes as $child) {
                $content .= $this->sanitizeNode($child);
            }

            return $content;
        }

        $tag = strtolower($node->tagName);
        if (in_array($tag, self::DROP_CONTENT_TAGS, true)) {
            return '';
        }

        $content = '';
        foreach ($node->childNodes as $child) {
            $content .= $this->sanitizeNode($child);
        }

        if (! in_array($tag, self::ALLOWED_TAGS, true)) {
            return $content;
        }

        if ($tag === 'br') {
            return '<br>';
        }

        $attributes = '';
        $class = $this->safeClass($node->getAttribute('class'), $tag);
        if ($class !== null) {
            $attributes .= ' class="'.$class.'"';
        }

        if ($tag === 'li') {
            $listType = $node->getAttribute('data-list');
            if (in_array($listType, ['bullet', 'ordered'], true)) {
                $attributes .= ' data-list="'.$listType.'"';
            }
        }

        if ($tag === 'a') {
            $href = $this->safeHref($node->getAttribute('href'));
            if ($href === null) {
                return $content;
            }

            return '<a href="'.htmlspecialchars($href, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8').'" target="_blank" rel="noopener noreferrer">'.$content.'</a>';
        }

        if ($tag === 'span') {
            $style = $this->safeStyle($node->getAttribute('style'));
            if ($style !== null) {
                $attributes .= ' style="'.htmlspecialchars($style, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8').'"';
            }
        }

        return '<'.$tag.$attributes.'>'.$content.'</'.$tag.'>';
    }

    private function safeClass(string $class, string $tag): ?string
    {
        $allowed = [];

        foreach (preg_split('/\s+/', trim($class), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $candidate) {
            $textStyle = $tag === 'span'
                && preg_match('/^ql-(?:font-(?:serif|monospace)|size-(?:small|large|huge))$/', $candidate) === 1;
            $blockStyle = in_array($tag, ['li', 'p', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6'], true)
                && (
                    in_array($candidate, ['ql-align-center', 'ql-align-right', 'ql-align-justify', 'ql-direction-rtl'], true)
                    || preg_match('/^ql-indent-[1-8]$/', $candidate) === 1
                );

            if ($textStyle || $blockStyle) {
                $allowed[] = $candidate;
            }
        }

        return $allowed === [] ? null : implode(' ', $allowed);
    }

    private function safeStyle(string $style): ?string
    {
        $allowed = [];

        foreach (explode(';', $style) as $declaration) {
            $parts = explode(':', $declaration, 2);
            if (count($parts) !== 2) {
                continue;
            }

            $property = strtolower(trim($parts[0]));
            $value = trim($parts[1]);
            if (! in_array($property, ['color', 'background-color'], true) || ! $this->isSafeColor($value)) {
                continue;
            }

            $allowed[$property] = $value;
        }

        return $allowed === [] ? null : implode('; ', array_map(
            fn (string $property, string $value): string => $property.': '.$value,
            array_keys($allowed),
            array_values($allowed)
        ));
    }

    private function isSafeColor(string $color): bool
    {
        return preg_match('/^(?:#[\da-f]{3}|#[\da-f]{4}|#[\da-f]{6}|#[\da-f]{8})$/i', $color) === 1
            || preg_match('/^(?:rgb|rgba|hsl|hsla)\([0-9.%+,\s\/-]+\)$/i', $color) === 1
            || in_array(strtolower($color), ['transparent', 'black', 'white', 'red', 'blue', 'yellow', 'green', 'purple', 'orange', 'pink'], true);
    }

    private function safeHref(string $href): ?string
    {
        $href = trim($href);
        if ($href === '') {
            return null;
        }

        $normalized = preg_replace('/[\x00-\x20\x7f]+/u', '', $href) ?? $href;
        $scheme = parse_url($normalized, PHP_URL_SCHEME);

        if ($scheme !== null && ! in_array(strtolower($scheme), ['http', 'https', 'mailto'], true)) {
            return null;
        }

        if (str_starts_with($normalized, '//') || str_starts_with($normalized, '\\\\')) {
            return null;
        }

        return $href;
    }
}
