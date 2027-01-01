<?php

declare(strict_types=1);

namespace SyntaxDevTeam\Cms\Core;

interface ArticleThemeInterface
{
    /** @param array{path: string, language?: string, published?: string, modified?: string} $metadata */
    public function start_article_page(string $title, string $description, array $metadata, bool $indexable = true): void;

    /** Language of the next public page: pl, en or und for the portal default. */
    public function set_page_language(string $language): void;

    public function render_article_catalog(array $model): void;

    /** Public course page: ordered lessons of one article series. */
    public function render_article_series(array $model): void;
}
