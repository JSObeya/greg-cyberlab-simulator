<?php

namespace App\Services\Lms;

class HtmlSanitizerService
{
    private const ALLOWED_TAGS = '<p><br><strong><b><em><i><u><ul><ol><li><h3><h4><h5><blockquote><code><pre><table><thead><tbody><tr><th><td><span><a>';

    /**
     * Sanitize user-generated HTML strictly to prevent XSS / script execution.
     */
    public function sanitize(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        // Remove dangerous container elements including their contents
        $clean = (string) preg_replace('#<(script|style|iframe|object|embed|svg|form|input|button)\b[^>]*>.*?</\1>#is', '', $html);
        $clean = (string) preg_replace('#<(script|style|iframe|object|embed|svg|form|input|button)\b[^>]*\/?>#is', '', $clean);

        // Strip all tags outside safe allow-list
        $clean = strip_tags($clean, self::ALLOWED_TAGS);

        // Strip inline event handlers (onclick=, onerror=, onload=, etc.)
        $clean = (string) preg_replace('/\son[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $clean);

        // Strip javascript:, vbscript:, data: URIs in href/src
        $clean = (string) preg_replace('/\s(href|src)\s*=\s*(["\'])\s*(?:javascript|vbscript|data):[^"\']*\2/i', ' $1="#"', $clean);

        return trim($clean);
    }

    /**
     * Sanitize every block payload inside a Lesson's block list.
     *
     * @param  array<int, array<string, mixed>>  $blocks
     * @return array<int, array<string, mixed>>
     */
    public function sanitizeBlocks(array $blocks): array
    {
        return array_values(array_map(function (array $block): array {
            if (isset($block['content']) && is_string($block['content'])) {
                $block['content'] = $this->sanitize($block['content']);
            }
            if (isset($block['html']) && is_string($block['html'])) {
                $block['html'] = $this->sanitize($block['html']);
            }
            if (isset($block['title']) && is_string($block['title'])) {
                $block['title'] = strip_tags($block['title']);
            }

            return $block;
        }, $blocks));
    }
}
