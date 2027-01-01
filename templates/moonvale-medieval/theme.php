<?php

declare(strict_types=1);

namespace SyntaxDevTeam\Cms\Templates\MoonvaleMedievalTheme;

use SyntaxDevTeam\Cms\Templates\EquestriaTheme\Theme as EquestriaTheme;

require_once dirname(__DIR__) . '/equestria/theme.php';

final class Theme extends EquestriaTheme
{
    protected const ASSET_THEME = 'moonvale-medieval';
    protected const LOGO_SIZE = [512, 512];

    private const FIRST_CHAPTER = 'clans';
    private const LOCAL_ART_PATH = '/uploads/branding/moonvale-medieval/';

    private const CHAPTERS = [
        'survival' => [
            'art' => 'homestead',
            'crest' => 'crest-wolf.webp',
            'fallback' => 'pasture',
            'height' => 879,
            'label' => 'Survival',
            'title' => 'Zbuduj swój kawałek świata',
            'description' => 'Eksploruj i buduj we własnym tempie. Graj solo albo twórz wspólne projekty ze społecznością.',
        ],
        'horses' => [
            'art' => 'pasture',
            'crest' => 'crest.webp',
            'height' => 879,
            'label' => 'Konie',
            'title' => 'Od własnej stajni do hodowli',
            'description' => 'Buduj stajnie, hoduj i trenuj konie. Rozwijaj ich umiejętności i sprzedawaj je innym graczom.',
        ],
        'economy' => [
            'art' => 'market-37',
            'crest' => 'crest-vulture.webp',
            'fallback' => 'ramparts',
            'height' => 883,
            'label' => 'Ekonomia',
            'title' => 'Zbuduj własne imperium ekonomiczne',
            'description' => 'Zarabiaj na pracy, rozwijaj farmy i handluj z innymi graczami. Inwestuj zyski w kolejne przedsięwzięcia.',
        ],
        'clans' => [
            'art' => 'citadel',
            'crest' => 'crest-tower.webp',
            'height' => 945,
            'label' => 'Klany',
            'title' => 'Wznieś twierdzę pod wspólnym sztandarem',
            'description' => 'Zbierz klan i zbuduj zamek, który stanie się waszą siedzibą.',
        ],
        'pvp' => [
            'art' => 'ramparts',
            'crest' => 'crest-swords.webp',
            'height' => 883,
            'label' => 'PvP',
            'title' => 'Stań do walki',
            'description' => 'Sprawdź się w PvP i walcz u boku swojego klanu.',
        ],
    ];

    public function __construct(array $config = [])
    {
        parent::__construct($config + [
            'public_default_title' => 'MoonVale.pl — Konie, klany i PvP w Minecraft',
            'public_eyebrow' => 'Minecraft • Konie • Klany • PvP',
            'public_meta_description' => 'Trenuj konie, buduj zamki i walcz w PvP u boku swojego klanu na średniowiecznym serwerze Minecraft MoonVale.',
            'public_social_image_alt' => 'Herb MoonVale z koniem i półksiężycem',
            'public_theme_color' => '#111b2b',
            'public_footer_text' => '',
        ]);
    }

    public function homepageDefaults(): array
    {
        return require __DIR__ . '/content.php';
    }

    protected function renderThemeStyles(bool $homepage = false, bool $commerce = false): void
    {
        parent::renderThemeStyles($homepage, $commerce);
        echo '<link rel="stylesheet" href="' . $this->asset('css/medieval.css') . '">';
        if ($homepage) {
            echo '<link rel="stylesheet" href="' . $this->asset('css/medieval-scene.css') . '">';
            if ($this->localArtwork('trail-13.webp') !== null && $this->localArtwork('coast-1.webp') !== null) {
                echo '<link rel="stylesheet" href="' . $this->asset('css/medieval-gallery.css') . '">';
            }
            echo '<script defer src="' . $this->asset('js/medieval-scene.js') . '"></script>';
        }
    }

    /** @param array{art: string, fallback?: string} $chapter */
    private function chapterImage(array $chapter, string $suffix = ''): string
    {
        $filename = $chapter['art'] . $suffix . '.webp';
        $fallback = ($chapter['fallback'] ?? $chapter['art']) . $suffix . '.webp';

        return $this->localArtwork($filename) ?? $this->asset('img/' . $fallback);
    }

    private function localArtwork(string $filename): ?string
    {
        $path = self::LOCAL_ART_PATH . $filename;
        $file = dirname(__DIR__, 2) . $path;

        return is_file($file) ? $path . '?v=' . filemtime($file) : null;
    }

    protected function renderHomepageArtwork(): void
    {
        require __DIR__ . '/views/hero-background.php';
    }

    protected function renderHomepageHeroFooter(): void
    {
        require __DIR__ . '/views/scene-selector.php';
    }

    protected function moonvaleLogoAsset(): ?string
    {
        return $this->asset('img/crest.webp');
    }
}
