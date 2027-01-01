<?php

declare(strict_types=1);

namespace SyntaxDevTeam\Cms\Templates\Shared;

use SyntaxDevTeam\Cms\Core\AdSenseSettings;

trait AdSenseTrait
{
    private string $adSenseClient = '';
    private bool $adSenseWaits = true;

    /** @param array<string, mixed> $config */
    private function configureAdSense(array $config): void
    {
        $this->adSenseClient = AdSenseSettings::client($config);
        $this->adSenseWaits = AdSenseSettings::waitsForConsent($config);
    }

    private function renderAdSenseScript(bool $indexable): void
    {
        if (!$indexable || $this->adSenseClient === '') {
            return;
        }

        if ($this->adSenseWaits) {
            $path = '/templates/shared/assets/js/ads-consent.js';
            echo '<script src="' . $path . '?v=' . filemtime(dirname(__DIR__, 2) . $path) . '"></script>';
        }
        echo '<script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=';
        echo $this->escape($this->adSenseClient) . '" crossorigin="anonymous"></script>';
    }
}
