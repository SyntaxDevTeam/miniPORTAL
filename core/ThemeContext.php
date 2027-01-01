<?php

declare(strict_types=1);

namespace SyntaxDevTeam\Cms\Core;

/** Presentation context; never confers permissions or controls routing. */
enum ThemeContext: string
{
    case Public = 'public';
    case Admin = 'admin';

    public static function forRequest(Request $request): self
    {
        $path = $request->path();
        foreach (['/admin', '/account', '/minecraft/auth'] as $prefix) {
            if ($path === $prefix || str_starts_with($path, $prefix . '/')) {
                return self::Admin;
            }
        }
        return self::Public;
    }

    /** A protected public-design preview renders the public skin, but remains a private request. */
    public static function forPresentation(Request $request): self
    {
        return $request->path() === '/admin/homepage/preview' ? self::Public : self::forRequest($request);
    }

    public function settingKey(): string
    {
        return $this->value . '_theme';
    }
}
