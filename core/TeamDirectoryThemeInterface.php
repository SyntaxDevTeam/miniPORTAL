<?php

declare(strict_types=1);

namespace SyntaxDevTeam\Cms\Core;

interface TeamDirectoryThemeInterface
{
    /**
     * Renders the public team list (empty `member`) or a single member profile.
     *
     * @param array<string, mixed> $model
     */
    public function render_team_directory(array $model): void;
}
