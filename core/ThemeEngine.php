<?php

declare(strict_types=1);

namespace SyntaxDevTeam\Cms\Core;

use RuntimeException;

final class ThemeEngine
{
    public function __construct(
        private readonly string $templatesPath,
    ) {
    }

    public function load(string $themeName, array $config = []): ThemeInterface
    {
        if (preg_match('/^[a-z][a-z0-9_-]*$/', $themeName) !== 1) {
            throw new RuntimeException('Nazwa motywu zawiera niedozwolone znaki.');
        }

        $themeFile = $this->templatesPath . '/' . $themeName . '/theme.php';

        if (!is_file($themeFile)) {
            throw new RuntimeException("Nie znaleziono pliku motywu: {$themeName}");
        }

        require_once $themeFile;

        $className = $this->className($themeName);

        if (!class_exists($className)) {
            throw new RuntimeException("Motyw {$themeName} nie udostępnia klasy {$className}.");
        }

        $theme = new $className($config);

        if (!$theme instanceof ThemeInterface) {
            throw new RuntimeException("Motyw {$themeName} nie implementuje ThemeInterface.");
        }

        return $theme;
    }

    /**
     * Resolve only the context for this request. A broken public skin cannot
     * make the admin login instantiate it. Config values never form raw paths.
     * The old single theme setting remains a fallback during the migration.
     */
    public function loadContext(ThemeContext $context, array $config, string $environmentFallback = 'default'): ThemeSelection
    {
        $available = $this->available();
        $candidates = array_unique([
            (string) ($config[$context->settingKey()] ?? ''),
            (string) ($config['theme'] ?? ''),
            $environmentFallback,
            'default',
        ]);
        foreach ($candidates as $name) {
            if (!isset($available[$name])) {
                continue;
            }
            try {
                $theme = $this->load($name, array_replace($config, ['theme' => $name, 'theme_context' => $context->value]));
                return new ThemeSelection($context, $name, $theme);
            } catch (\Throwable $exception) {
                if ($name === 'default') {
                    throw new RuntimeException('Motyw awaryjny jest niedostępny.', 0, $exception);
                }
                error_log('[miniPORTAL] theme_load_failed context=' . $context->value . ' theme=' . $name . ' exception=' . $exception::class);
            }
        }
        throw new RuntimeException('Brak dostępnego motywu.');
    }

    /**
     * @return array<string, string>
     */
    public function available(): array
    {
        $themes = [];
        foreach (glob(rtrim($this->templatesPath, '/') . '/*/theme.php') ?: [] as $file) {
            $name = basename(dirname($file));
            if (preg_match('/^[a-z][a-z0-9_-]*$/', $name) === 1) {
                $themes[$name] = ucfirst(str_replace(['-', '_'], ' ', $name));
            }
        }
        ksort($themes);

        return $themes;
    }

    private function className(string $themeName): string
    {
        $namespacePart = str_replace(' ', '', ucwords(str_replace(['-', '_'], ' ', $themeName)));

        return "SyntaxDevTeam\\Cms\\Templates\\{$namespacePart}Theme\\Theme";
    }
}
