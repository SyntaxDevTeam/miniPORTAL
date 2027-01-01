<?php

declare(strict_types=1);

namespace SyntaxDevTeam\Cms\Templates\Shared;

trait TranslationCenterTrait
{
    public function render_translation_center(array $model): void
    {
        $escape = static fn (string|int $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
        foreach (['documentation.css', 'project-catalog.css', 'translation-center.css'] as $stylesheet) {
            $path = '/templates/shared/assets/css/' . $stylesheet;
            echo '<link rel="stylesheet" href="' . $path . '?v=' . filemtime(dirname(__DIR__, 2) . $path) . '">';
        }
        require __DIR__ . '/views/translation-center.php';
    }
}
