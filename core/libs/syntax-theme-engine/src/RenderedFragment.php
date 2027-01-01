<?php

declare(strict_types=1);

namespace SyntaxTheme;

/**
 * Opaque HTML from a trusted presentation callback. Arbitrary strings cannot be
 * passed as fragments; the caller must explicitly capture already-rendered markup.
 * Do not use for raw content received from HTTP or storage.
 */
final readonly class RenderedFragment
{
    private function __construct(private string $html) {}

    public static function capture(\Closure $render): self
    {
        $level=ob_get_level();
        ob_start();
        try {
            $render();
            if (ob_get_level()!==$level+1) throw new \RuntimeException('Unbalanced presentation output buffer');
            return new self((string)ob_get_contents());
        } finally {
            while (ob_get_level()>$level) ob_end_clean();
        }
    }

    public function html(): string { return $this->html; }
}
