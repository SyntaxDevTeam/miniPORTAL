<?php

declare(strict_types=1);
namespace SyntaxDevTeam\Cms\Core;

interface MediaCatalogInterface
{
    public const CAPABILITY = 'media.catalog';
    public function available(): bool;
    /** @return array<string,string> */
    public function options(string $category = ''): array;
    public function findReferenceByPublicPath(string $publicPath): ?MediaReference;
}
