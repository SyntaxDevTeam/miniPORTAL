<?php

declare(strict_types=1);

namespace SyntaxDevTeam\Cms\Core;

/**
 * Language of the few texts the core itself shows to visitors, and of pages without a language field.
 * The portal stays single-language: this is not a translation layer.
 */
final class PublicLanguage
{
    /** @param array<string, mixed> $config */
    public static function isPolish(array $config): bool
    {
        $app = is_array($config['app'] ?? null) ? $config['app'] : [];

        return str_starts_with(strtolower((string) ($app['public_locale'] ?? '')), 'pl');
    }

    /** @param array<string, mixed> $config */
    public static function text(array $config, string $polish, string $english): string
    {
        return self::isPolish($config) ? $polish : $english;
    }

    /** Tells Polish from English content, ignoring markup, links and code. */
    public static function detect(string $content): string
    {
        $text = (string) preg_replace(
            ['~```.*?```~su', '~<(script|style|code|pre)\b.*?</\1>~isu', '~<[^>]*>~u', '~https?://\S+~u'],
            ' ',
            $content
        );
        $letters = preg_match_all('/\p{L}/u', $text);
        if ($letters === false || $letters < 20) {
            return 'und';
        }
        $polish = (int) preg_match_all('/[ąćęłńóśźż]/iu', $text);

        // Polish prose has about 7% of such letters; an English page with a few Polish names stays below 2.5%.
        return $polish / $letters >= 0.025 ? 'pl' : 'en';
    }
}
