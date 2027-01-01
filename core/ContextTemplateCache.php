<?php

declare(strict_types=1);

namespace SyntaxDevTeam\Cms\Core;

/** Keep public render fragments apart across themes; private UI never hits shared HTML cache. */
final readonly class ContextTemplateCache implements TemplateCacheInterface
{
    public function __construct(
        private TemplateCacheInterface $cache,
        private ThemeContext $context,
        private string $themeName,
        private string $releaseRevision = '',
    ) {
    }

    public function remember(string $namespace, string $key, callable $renderer, array $tags = []): string
    {
        if ($namespace === 'public' || $namespace === 'public-data') {
            if ($this->context === ThemeContext::Admin) {
                return $renderer();
            }
            return $this->cache->remember($namespace, $this->releaseRevision . "\0" . $this->themeName . "\0" . $key, $renderer, array_values(array_unique([...$tags, 'theme'])));
        }
        // Existing caches for non-HTML service data retain their contract.
        return $this->cache->remember($namespace, $key, $renderer, $tags);
    }

    public function invalidateTags(array $tags): int { return $this->cache->invalidateTags($tags); }
    public function clear(): int { return $this->cache->clear(); }
    public function stats(): array { return $this->cache->stats(); }
}
