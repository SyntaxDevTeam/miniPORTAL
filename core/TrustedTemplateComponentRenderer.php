<?php

declare(strict_types=1);

namespace SyntaxDevTeam\Cms\Core;

use RuntimeException;

/**
 * Transitional adapter to existing, trusted PHP view files. The future
 * SyntaxTheme Engine implementation will use the same ComponentRenderer contract.
 * No request-controlled include paths, eval, template authoring or raw HTML input.
 */
final readonly class TrustedTemplateComponentRenderer implements ComponentRenderer
{
    public function __construct(
        private string $themeName = 'default',
        private ThemeContext $context = ThemeContext::Public,
        private string $templatesPath = __DIR__ . '/../templates',
    ) {
        if (preg_match('/^[a-z][a-z0-9_-]*$/D', $themeName) !== 1) {
            throw new RuntimeException('Invalid theme identifier');
        }
    }

    public function render(ThemeComponent $component, array $data): string
    {
        $component->assertData($this->context, $data);
        $root = realpath($this->templatesPath);
        if ($root === false) {
            throw new RuntimeException('Missing template root');
        }
        $relative = $component->value . '.php';
        $candidates = $component->allowsThemeOverride()
            ? [$this->themeName . '/views/' . $this->context->value . '/' . $relative, $this->themeName . '/views/components/' . $relative]
            : [];
        $candidates[] = 'Shared/views/components/' . $relative;
        foreach ($candidates as $candidate) {
            $path = realpath($root . '/' . $candidate);
            if ($path !== false && str_starts_with($path, $root . DIRECTORY_SEPARATOR) && is_file($path)) {
                return self::capture($path, $data);
            }
        }
        throw new RuntimeException('Missing component template: ' . $component->value);
    }

    private static function capture(string $path, array $data): string
    {
        $escape = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $level = ob_get_level();
        ob_start();
        try {
            require $path;
            return (string) ob_get_contents();
        } finally {
            while (ob_get_level() > $level) { ob_end_clean(); }
        }
    }
}
