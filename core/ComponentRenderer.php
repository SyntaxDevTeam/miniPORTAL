<?php

declare(strict_types=1);

namespace SyntaxDevTeam\Cms\Core;

/** Stable integration boundary for trusted presentation components; no database or ACL decisions. */
interface ComponentRenderer
{
    public function render(ThemeComponent $component, array $data): string;
}
