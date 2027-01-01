<?php
declare(strict_types=1);

namespace SyntaxDevTeam\Cms\Templates\SyntaxlauncherTheme;

use SyntaxDevTeam\Cms\Core\PublicAnalyticsThemeInterface;

require_once __DIR__ . '/FlightLayout.php';
require_once __DIR__ . '/Components.php';

// miniPORTAL-source i jego instalator mają dodatkowe interfejsy modułów.
require_once __DIR__ . (interface_exists(PublicAnalyticsThemeInterface::class)
    ? '/PortalCurrent.php'
    : '/PortalClassic.php');
