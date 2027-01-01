<?php

declare(strict_types=1);

namespace SyntaxDevTeam\Cms\Core;

/**
 * Optional presentation capability: the role generator workspace (docs/ROLE_GENERATOR.md).
 * The module passes data only; HTML, CSS and JavaScript stay in templates/.
 */
interface RoleGeneratorThemeInterface
{
    /**
     * @param array{
     *     catalogs: list<array{project: string, versions: list<array{version: string, uploaded_at: string, bytes: int, sha256: string}>}>,
     *     project: string,
     *     version: string,
     *     api: array{catalog: string, import_url: string},
     *     url_hosts: list<string>
     * } $model
     */
    public function render_role_generator(array $model): void;
}
