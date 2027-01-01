<?php

declare(strict_types=1);

namespace SyntaxDevTeam\Cms\Core;

/** Resolved name and legacy theme object for one request. */
final readonly class ThemeSelection
{
    public function __construct(
        public ThemeContext $context,
        public string $name,
        public ThemeInterface $theme,
    ) {
    }
}
