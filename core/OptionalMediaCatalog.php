<?php

declare(strict_types=1);
namespace SyntaxDevTeam\Cms\Core;

final readonly class OptionalMediaCatalog implements MediaCatalogInterface
{
    public function __construct(private CapabilityRegistry $registry) {}
    private function provider(): ?MediaCatalogInterface
    {
        $provider = $this->registry->optionalImplementation(self::CAPABILITY, MediaCatalogInterface::class);
        return $provider instanceof MediaCatalogInterface ? $provider : null;
    }
    public function available(): bool { return $this->provider()?->available() ?? false; }
    public function options(string $category = ''): array { return $this->provider()?->options($category) ?? []; }
    public function findReferenceByPublicPath(string $publicPath): ?MediaReference { return $this->provider()?->findReferenceByPublicPath($publicPath); }
}
