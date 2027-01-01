<?php

declare(strict_types=1);

namespace SyntaxDevTeam\Cms\Templates\Shared;

trait FastStatsTrait
{
    private ?bool $publicAnalyticsEligibility = null;

    public function set_public_analytics(bool $eligible): void
    {
        $this->publicAnalyticsEligibility = $eligible;
    }

    private function renderFastStatsScript(bool $indexable, bool $supportsBoost = false): void
    {
        $public = $this->publicAnalyticsEligibility ?? $indexable;
        $this->publicAnalyticsEligibility = null;
        $track = $public && http_response_code() < 400
            && preg_match('~^/(?:admin|account|auth|api|metrics)(?:/|$)~', $this->publicPath) !== 1;
        if (!$this->publicFastStatsEnabled || (!$track && !$supportsBoost)) {
            return;
        }

        $path = '/templates/shared/assets/js/faststats.js';
        $version = filemtime(dirname(__DIR__, 2) . $path);
        echo '<script id="faststats-analytics" type="module" src="' . $path . '?v=' . $version . '"';
        if ($supportsBoost) {
            echo ' data-faststats-boost';
        }
        if ($track) {
            echo ' data-faststats-site-key="' . $this->escape($this->publicFastStatsSiteKey) . '"';
            echo ' data-faststats-cookieless="' . ($this->publicFastStatsCookieless ? '1' : '0') . '"';
            echo ' data-faststats-web-vitals="' . ($this->publicFastStatsWebVitals ? '1' : '0') . '"';
            echo ' data-faststats-error-tracking="' . ($this->publicFastStatsErrorTracking ? '1' : '0') . '"';
            echo ' data-faststats-session-replays="' . ($this->publicFastStatsSessionReplays ? '1' : '0') . '"';
            echo ' data-faststats-debug="' . ($this->publicFastStatsDebug ? '1' : '0') . '"';
        }
        echo '></script>';
    }
}
