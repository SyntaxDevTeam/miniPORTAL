<?php

declare(strict_types=1);
namespace SyntaxDevTeam\Cms\Core;

final readonly class MediaReference
{
    public function __construct(public string $publicPath, public string $title, public string $altText) {}
}
