<?php

declare(strict_types=1);

namespace SyntaxDevTeam\Cms\Templates\Shared;

trait RoleGeneratorTrait
{
    public function render_role_generator(array $model): void
    {
        $escape = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
        $this->roleGeneratorAsset('css', 'role-generator.css');
        require __DIR__ . '/views/role-generator.php';
        $this->roleGeneratorAsset('js', 'role-generator-core.js');
        $this->roleGeneratorAsset('js', 'role-generator.js');
    }

    private function roleGeneratorAsset(string $type, string $file): void
    {
        $path = '/templates/shared/assets/' . $type . '/' . $file;
        $url = htmlspecialchars($path . '?v=' . filemtime(dirname(__DIR__, 2) . $path), ENT_QUOTES, 'UTF-8');
        echo $type === 'css' ? '<link rel="stylesheet" href="' . $url . '">' : '<script defer src="' . $url . '"></script>';
    }
}
