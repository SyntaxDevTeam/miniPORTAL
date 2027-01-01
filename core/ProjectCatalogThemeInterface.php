<?php

declare(strict_types=1);

namespace SyntaxDevTeam\Cms\Core;

interface ProjectCatalogThemeInterface
{
    /** @param array<string, mixed> $model */
    public function render_project_catalog(array $model): void;
}
