<?php

declare(strict_types=1);

namespace SyntaxDevTeam\Cms\Core;

interface AdminWorkspaceThemeInterface
{
    /** @param array{mode:string,rows:list<array>,categories?:list<string>,shortcuts?:list<array>} $model */
    public function render_admin_workspace_editor(array $model, string $csrfToken): void;
}
