<?php

declare(strict_types=1);

namespace SyntaxDevTeam\Cms\Modules\Articles;

/** An ordered course: lessons are articles that point to the series with a position. */
final readonly class ArticleSeries
{
    public function __construct(
        public int $id,
        public string $title,
        public string $slug,
        public string $description,
        public int $lessons = 0,
        public int $publishedLessons = 0,
    ) {
    }
}
