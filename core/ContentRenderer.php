<?php

declare(strict_types=1);

namespace SyntaxDevTeam\Cms\Core;

final class ContentRenderer
{
    public const HTML = 'html';
    public const TEXT = 'text';
    public const MARKDOWN = 'markdown';
    public const MARKDOWN_NO_HTML = 'markdown_no_html';

    public function render(string $content, string $format): string
    {
        return match ($format) {
            self::TEXT => '<p>' . nl2br(htmlspecialchars($content, ENT_QUOTES, 'UTF-8')) . '</p>',
            self::MARKDOWN => (new MarkdownRenderer())->render($content),
            self::MARKDOWN_NO_HTML => (new MarkdownRenderer(allowHtml: false))->render($content),
            default => (new RichTextSanitizer())->sanitize($content),
        };
    }

    public function prepareForStorage(string $content, string $format): string
    {
        return $this->normalizeFormat($format) === self::MARKDOWN
            ? trim($content)
            : (new RichTextSanitizer())->sanitize($content);
    }

    public function normalizeFormat(string $format): string
    {
        return $format === self::MARKDOWN ? self::MARKDOWN : self::HTML;
    }
}
