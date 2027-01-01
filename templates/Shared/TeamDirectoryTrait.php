<?php

declare(strict_types=1);

namespace SyntaxDevTeam\Cms\Templates\Shared;

trait TeamDirectoryTrait
{
    public function render_team_directory(array $model): void
    {
        $layout=method_exists($this,'layout')?$this->layout(false):null;
        if($layout!==null){
            echo $layout->render('team-directory',TeamDirectoryViewModel::from($model));
            return;
        }
        $escape = static fn (string|int $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
        foreach (['documentation.css', 'project-catalog.css', 'team-directory.css'] as $stylesheet) {
            $path = '/templates/shared/assets/css/' . $stylesheet;
            echo '<link rel="stylesheet" href="' . $path . '?v=' . filemtime(dirname(__DIR__, 2) . $path) . '">';
        }
        require __DIR__ . '/views/team-directory.php';
    }
}
