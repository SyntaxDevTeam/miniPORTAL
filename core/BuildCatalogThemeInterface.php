<?php

declare(strict_types=1);

namespace SyntaxDevTeam\Cms\Core;

interface BuildCatalogThemeInterface
{
    /** @param array<string, mixed> $model */
    public function render_build_catalog(array $model): void;
}
