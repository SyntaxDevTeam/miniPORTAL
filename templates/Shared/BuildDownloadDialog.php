<?php

declare(strict_types=1);

namespace SyntaxDevTeam\Cms\Templates\Shared;

final class BuildDownloadDialog
{
    public static function render(): void
    {
        $css = '/templates/shared/assets/css/build-download.css';
        $script = '/templates/shared/assets/js/build-download.js';
        $root = dirname(__DIR__, 2);
        echo '<link rel="stylesheet" href="' . $css . '?v=' . filemtime($root . $css) . '">';
        echo '<script defer src="' . $script . '?v=' . filemtime($root . $script) . '"></script>';
        require __DIR__ . '/views/build-download-dialog.php';
    }
}
