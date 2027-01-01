<?php

declare(strict_types=1);

namespace SyntaxDevTeam\Cms\Core;

/**
 * Optional presentation capability: a database workspace with an object tree, tabs, an editable
 * data grid, structure forms and an SQL console. Modules pass data only; HTML, CSS and JavaScript
 * stay in templates/. Model contract: docs/SQL_MANAGER.md, section „Model widoku”.
 */
interface DatabaseWorkspaceThemeInterface
{
    /** @param array<string, mixed> $model */
    public function render_database_workspace(array $model): void;
}
