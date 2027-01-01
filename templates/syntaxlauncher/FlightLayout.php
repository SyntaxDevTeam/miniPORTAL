<?php
declare(strict_types=1);

namespace SyntaxDevTeam\Cms\Templates\SyntaxlauncherTheme;

trait FlightLayout
{
    private function flightAsset(string $name): string
    {
        $path = __DIR__ . '/assets/' . $name;
        $version = is_file($path) ? (string) filemtime($path) : '1';
        return '/templates/syntaxlauncher/assets/' . $name . '?v=' . $version;
    }

    private function flightHead(): void
    {
        echo '<link rel="stylesheet" href="' . $this->flightAsset('launcher.css') . '">';
    }

    private function flightOpen(bool $home): void
    {
        $mode = $home ? 'home' : ($this->publicStandalone ? 'store' : 'page');
        echo '<div id="sl-shell"><div id="sl-history" hx-history-elt>';
        echo '<div id="sl-route" data-view="' . $mode . '">';
    }

    private function flightControls(): void
    {
        if ($this->publicStandalone) {
            return;
        }
        echo '<div class="sl-controls" hidden>';
        echo '<button id="sl-replay" type="button"><span aria-hidden="true">↻</span> Powtórz intro</button>';
        echo '<button id="sl-motion" type="button" role="switch" aria-checked="true">Animacje <i></i></button></div>';
    }

    private function flightClose(): void
    {
        echo '</div>'; // sl-shell
        if ($this->publicStandalone) {
            return;
        }
        $brand = $this->escape($this->publicName);
        echo '<div id="sl-flight" hidden>';
        echo '<canvas id="sl-cpu" hidden aria-hidden="true"></canvas><canvas id="sl-scene" hidden aria-hidden="true"></canvas>';
        echo '<canvas id="sl-particles" aria-hidden="true"></canvas>';
        echo '<div id="sl-space"><div id="sl-world"></div></div><div class="sl-lens"></div>';
        echo '<div id="sl-load" role="status"><img src="' . $this->flightAsset('logo.png') . '" width="64" height="64" alt="">';
        echo $brand . '<progress max="4" value="0" aria-label="Ładowanie świata"></progress></div>';
        echo '<button type="button" id="sl-skip">Pomiń <kbd>Esc</kbd></button></div>';
        echo '<div id="sl-boot" hidden><strong>' . $brand . '</strong>';
        echo '<progress max="1" value="0" aria-label="Uruchamianie"></progress><span></span></div>';
    }

    private function flightScripts(): void
    {
        if (!$this->publicStandalone) {
            echo '<script type="module" src="' . $this->flightAsset('navigation.js') . '"></script>';
        }
    }

    private function flightHeading(string $title): string
    {
        if (trim($title) === 'SyntaxLauncher') {
            return 'Syntax<span>Launcher</span>';
        }
        return $this->homepageHeading($title);
    }
}
