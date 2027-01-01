<?php

declare(strict_types=1);

namespace SyntaxDevTeam\Cms\Templates\Shared;

/** Widoki DatabaseWorkspaceThemeInterface, wspólne dla wszystkich motywów. */
trait DatabaseWorkspaceTrait
{
    public function render_database_workspace(array $model): void
    {
        $e = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $sprite = $e('/templates/shared/assets/img/database-icons.svg?v=' . filemtime(__DIR__ . '/../shared/assets/img/database-icons.svg'));
        $icon = static fn (string $name): string => '<svg class="dbm-icon" aria-hidden="true"><use href="' . $sprite . '#' . $name . '"/></svg>';
        $json = static fn (mixed $value): string => $e(json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
        $number = static fn (int|float|string|null $value): string => $value === null ? '–' : number_format((float) $value, 0, ',', "\u{a0}");
        $size = static function (int|float $bytes): string {
            foreach (['B', 'KB', 'MB', 'GB', 'TB'] as $unit) {
                if ($bytes < 1024 || $unit === 'TB') {
                    break;
                }
                $bytes /= 1024;
            }
            return number_format($bytes, $unit === 'B' ? 0 : 1, ',', "\u{a0}") . "\u{a0}" . $unit;
        };
        $url = static fn (string $view, string $database = '', string $table = '', array $extra = []): string
            => $e(($model['url'])($view, $database, $table, $extra));
        /** Przycisk wykonujący jedną operację; potwierdzenie pokazuje JavaScript, gdy zażąda go serwer. */
        $action = static fn (array $data, string $label, string $symbol, string $class = ''): string
            => '<button type="button" class="dbm-button ' . $class . '" data-dbm-action="' . $json($data) . '">' . $icon($symbol) . '<span>' . $e($label) . '</span></button>';
        $options = static function (iterable $values, string $selected, bool $named = false) use ($e): string {
            $html = '';
            foreach ($values as $value => $label) {
                $value = $named ? (string) $value : (string) $label;
                $html .= '<option value="' . $e($value) . '"' . ($value === $selected ? ' selected' : '') . '>' . $e($label) . '</option>';
            }
            return $html;
        };
        $collations = static function (array $groups, string $selected, string $empty) use ($e, $options): string {
            $html = '<option value="">' . $e($empty) . '</option>';
            foreach ($groups as $charset => $names) {
                $html .= '<optgroup label="' . $e($charset) . '">' . $options($names, $selected) . '</optgroup>';
            }
            return $html;
        };
        $database = (string) $model['database'];
        $table = (string) $model['table'];
        $manage = (bool) $model['manage'];
        $data = $model['data'];
        $directory = __DIR__ . '/views/database/';
        $view = $directory . preg_replace('/[^a-z]/', '', (string) $model['view']) . '.php';

        foreach (['vendor/codemirror/5.65.20/codemirror.min.css', 'vendor/codemirror/5.65.20/show-hint.css', 'css/database-workspace.css'] as $file) {
            echo '<link rel="stylesheet" href="' . $this->databaseAsset($file) . '">';
        }
        require $directory . 'layout.php';
        $scripts = ['js/database-workspace.js'];
        if ($manage) {
            $scripts = ['vendor/codemirror/5.65.20/codemirror.min.js', 'vendor/codemirror/5.65.20/sql.js', 'vendor/codemirror/5.65.20/show-hint.js',
                'vendor/codemirror/5.65.20/sql-hint.js', 'js/database-workspace.js', 'js/database-sql.js'];
        }
        if ($model['view'] === 'diagram') {
            $scripts[] = 'js/database-diagram.js';
        }
        foreach ($scripts as $file) {
            echo '<script defer src="' . $this->databaseAsset($file) . '"></script>';
        }
    }

    private function databaseAsset(string $file): string
    {
        return htmlspecialchars('/templates/shared/assets/' . $file . '?v=' . filemtime(__DIR__ . '/../shared/assets/' . $file), ENT_QUOTES, 'UTF-8');
    }
}
