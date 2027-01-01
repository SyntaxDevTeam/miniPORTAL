<?php

declare(strict_types=1);

namespace SyntaxDevTeam\Cms\Templates\Shared;

trait GeneratorTrait
{
    public function render_generator_form(array $model): void
    {
        $escape = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
        $this->generatorAsset('css', 'generator.css');
        require __DIR__ . '/views/generator-form.php';
        $this->generatorAsset('js', 'generator-form.js');
    }

    public function render_job_progress(array $model, bool $fragment = false): void
    {
        $escape = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
        if ($fragment) {
            require __DIR__ . '/views/job-progress.php';
            return;
        }
        $this->generatorAsset('css', 'generator.css');
        require __DIR__ . '/views/job-progress.php';
        $this->generatorAsset('js', 'job-progress.js');
    }

    private function generatorAsset(string $type, string $file): void
    {
        $path = '/templates/shared/assets/' . $type . '/' . $file;
        $url = htmlspecialchars($path . '?v=' . filemtime(dirname(__DIR__, 2) . $path), ENT_QUOTES, 'UTF-8');
        echo $type === 'css' ? '<link rel="stylesheet" href="' . $url . '">' : '<script defer src="' . $url . '"></script>';
    }
}
