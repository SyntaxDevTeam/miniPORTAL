<?php

declare(strict_types=1);

namespace SyntaxDevTeam\Cms\Core;

/** Optional presentation capability; legacy themes keep their existing fallback. */
interface TranslationCenterThemeInterface
{
    /** @param array<string, mixed> $model Data for one view; 'body' may hold a callable that renders inner content. */
    public function render_translation_center(array $model): void;
}
