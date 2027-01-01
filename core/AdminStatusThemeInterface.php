<?php

declare(strict_types=1);

namespace SyntaxDevTeam\Cms\Core;

/** Optional semantic coloring for dashboard metrics. */
interface AdminStatusThemeInterface extends ThemeInterface
{
    public function render_admin_metric(string $label, string $value, string $symbol, string $detail = '', string $tone = ''): void;
}
