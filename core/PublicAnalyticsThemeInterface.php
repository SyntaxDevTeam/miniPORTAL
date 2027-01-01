<?php

declare(strict_types=1);

namespace SyntaxDevTeam\Cms\Core;

interface PublicAnalyticsThemeInterface
{
    /** Set analytics eligibility for the next layout independently of search indexing. */
    public function set_public_analytics(bool $eligible): void;
}
