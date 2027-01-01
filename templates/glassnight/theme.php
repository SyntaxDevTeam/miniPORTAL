<?php

declare(strict_types=1);

namespace SyntaxDevTeam\Cms\Templates\GlassnightTheme;

use SyntaxDevTeam\Cms\Core\ContentRenderer;
use SyntaxDevTeam\Cms\Templates\Shared\AdminCatalogComponentsTrait;
use SyntaxDevTeam\Cms\Core\RichTextSanitizer;
use SyntaxDevTeam\Cms\Core\ThemeInterface;

final class Theme implements \SyntaxDevTeam\Cms\Core\PublicSearchThemeInterface, \SyntaxDevTeam\Cms\Core\PublicAnalyticsThemeInterface, \SyntaxDevTeam\Cms\Core\AdminStatusThemeInterface, \SyntaxDevTeam\Cms\Core\AdminWorkspaceThemeInterface, \SyntaxDevTeam\Cms\Core\RecruitmentThemeInterface, \SyntaxDevTeam\Cms\Core\BotControlThemeInterface, \SyntaxDevTeam\Cms\Core\CodeExamplesThemeInterface, \SyntaxDevTeam\Cms\Core\ApiReferenceThemeInterface, \SyntaxDevTeam\Cms\Core\DocumentHeaderThemeInterface, \SyntaxDevTeam\Cms\Core\ScheduleNoticeThemeInterface, \SyntaxDevTeam\Cms\Core\ScheduleThemeInterface, \SyntaxDevTeam\Cms\Core\PhotoCollectionThemeInterface, \SyntaxDevTeam\Cms\Core\QuestionCollectionThemeInterface, \SyntaxDevTeam\Cms\Core\PlayerShowcaseThemeInterface, \SyntaxDevTeam\Cms\Core\DocumentationThemeInterface, \SyntaxDevTeam\Cms\Core\TaskListThemeInterface, \SyntaxDevTeam\Cms\Core\AssetManagerThemeInterface, \SyntaxDevTeam\Cms\Core\TextWorkspaceThemeInterface, \SyntaxDevTeam\Cms\Core\CollapsibleSectionThemeInterface, \SyntaxDevTeam\Cms\Core\ArticleThemeInterface, \SyntaxDevTeam\Cms\Core\ProjectCatalogThemeInterface, \SyntaxDevTeam\Cms\Core\TeamDirectoryThemeInterface, \SyntaxDevTeam\Cms\Core\BuildCatalogThemeInterface, \SyntaxDevTeam\Cms\Core\TranslationCenterThemeInterface, \SyntaxDevTeam\Cms\Core\GeneratorThemeInterface, \SyntaxDevTeam\Cms\Core\RoleGeneratorThemeInterface, \SyntaxDevTeam\Cms\Core\TestLabThemeInterface, \SyntaxDevTeam\Cms\Core\DatabaseWorkspaceThemeInterface, ThemeInterface
{
    use \SyntaxDevTeam\Cms\Templates\Shared\FastStatsTrait;
    use \SyntaxDevTeam\Cms\Templates\Shared\AdSenseTrait;
    use \SyntaxDevTeam\Cms\Templates\Shared\AdminWorkspaceTrait;
    use \SyntaxDevTeam\Cms\Templates\Shared\RecruitmentTrait;
    use \SyntaxDevTeam\Cms\Templates\Shared\BotControlTrait;
    use \SyntaxDevTeam\Cms\Templates\Shared\ApiReferenceTrait;
    use \SyntaxDevTeam\Cms\Templates\Shared\ScheduleTrait;
    use \SyntaxDevTeam\Cms\Templates\Shared\PhotoCollectionTrait;
    use \SyntaxDevTeam\Cms\Templates\Shared\PlayerShowcaseTrait;
    use \SyntaxDevTeam\Cms\Templates\Shared\DocumentationTrait;
    use \SyntaxDevTeam\Cms\Templates\Shared\ArticleThemeTrait;
    use \SyntaxDevTeam\Cms\Templates\Shared\ProjectCatalogTrait;
    use \SyntaxDevTeam\Cms\Templates\Shared\TeamDirectoryTrait;
    use \SyntaxDevTeam\Cms\Templates\Shared\PublicSearchTrait;
    use \SyntaxDevTeam\Cms\Templates\Shared\TranslationCenterTrait;
    use \SyntaxDevTeam\Cms\Templates\Shared\GeneratorTrait;
    use \SyntaxDevTeam\Cms\Templates\Shared\RoleGeneratorTrait;
    use \SyntaxDevTeam\Cms\Templates\Shared\TestLabTrait;
    use \SyntaxDevTeam\Cms\Templates\Shared\DatabaseWorkspaceTrait;
    use \SyntaxDevTeam\Cms\Templates\Shared\BuildCatalogTrait;
    use \SyntaxDevTeam\Cms\Templates\Shared\DocumentHeaderTrait;
    use \SyntaxDevTeam\Cms\Templates\Shared\CodeExamplesTrait;
    use \SyntaxDevTeam\Cms\Templates\Shared\QuestionCollectionTrait;
    use AdminCatalogComponentsTrait;
    use \SyntaxDevTeam\Cms\Templates\Shared\ComponentViewsTrait;
    use \SyntaxDevTeam\Cms\Templates\Shared\ReferenceThemeCommonTrait;
    use \SyntaxDevTeam\Cms\Templates\Shared\ReferenceMetadataTrait;
    use \SyntaxDevTeam\Cms\Templates\Shared\ReferenceLayoutTrait;

    private const COMPONENT_THEME = 'glassnight';
    use \SyntaxDevTeam\Cms\Templates\Shared\TaskListTrait;
    use \SyntaxDevTeam\Cms\Templates\Shared\AssetManagerTrait;
    use \SyntaxDevTeam\Cms\Templates\Shared\TechnologyStripTrait;
    use \SyntaxDevTeam\Cms\Templates\Shared\LinkStripTrait;
    use \SyntaxDevTeam\Cms\Templates\Shared\PublicNavigationEditorTrait;
    use \SyntaxDevTeam\Cms\Templates\Shared\TextWorkspaceTrait;

    private readonly string $appVersion;

    private readonly string $publicName;

    private readonly string $publicDefaultTitle;

    private readonly string $publicEyebrow;

    private readonly string $publicMetaDescription;

    private readonly string $publicMetaKeywords;

    private readonly string $publicMetaAuthor;

    private readonly string $publicMetaRobots;

    private readonly string $publicLocale;

    private readonly string $publicLanguage;

    private readonly string $publicSocialImageUrl;

    private readonly string $publicSocialImageAlt;

    private readonly string $publicTwitterSite;

    private readonly string $publicThemeColor;

    private readonly string $publicGoogleSiteVerification;

    private readonly string $publicBingSiteVerification;

    private readonly string $publicFooterText;

    private readonly \SyntaxDevTeam\Cms\Core\PublicFooterSettings $footerSettings;

    private readonly string $publicFaviconPath;

    private readonly string $publicFaviconVersion;

    private string $publicUrl;

    private readonly string $publicPath;

    private readonly bool $publicFastStatsEnabled;

    private readonly string $publicFastStatsSiteKey;

    private readonly bool $publicFastStatsCookieless;

    private readonly bool $publicFastStatsWebVitals;

    private readonly bool $publicFastStatsErrorTracking;

    private readonly bool $publicFastStatsSessionReplays;

    private readonly bool $publicFastStatsDebug;

    private bool $currentPageIndexable = true;

    private array $publicNavigation = [];

    private bool $publicAuthenticated = false;

    private bool $publicStandalone = false;
    private string $storefrontColorScheme = 'light';

    private array $publicStandaloneNavigation = [];

    /** @var list<string> */
    private array $authEntryLocations = ['header'];

    private array $adminSearchItems = [];

    /** @var array<string, true> */
    private array $requiredAssets = [];

    /** @var array{role:string,label:string,stop_action:string,csrf_token:string}|null */
    private ?array $adminRolePreview = null;

    public function __construct(array $config = [])
    {
        $this->componentContext = \SyntaxDevTeam\Cms\Core\ThemeContext::tryFrom((string) ($config['theme_context'] ?? 'public')) ?? \SyntaxDevTeam\Cms\Core\ThemeContext::Public;
        $version = trim((string) ($config['version'] ?? ''));
        $this->appVersion = preg_match('/^\d+\.\d+\.\d+(?:-[a-z0-9.-]+)?$/i', $version) === 1 ? $version : '';
        $publicUrl = rtrim(trim((string) ($config['public_url'] ?? '')), '/');
        $this->publicUrl = filter_var($publicUrl, FILTER_VALIDATE_URL) !== false
            && str_starts_with($publicUrl, 'https://')
            && in_array((string) parse_url($publicUrl, PHP_URL_PATH), ['', '/'], true) ? $publicUrl : '';
        $this->publicName = trim((string) ($config['public_name'] ?? 'SyntaxDevTeam')) ?: 'SyntaxDevTeam';
        $this->publicDefaultTitle = trim((string) (
            $config['public_default_title'] ?? 'SyntaxDevTeam - software dla serwerów, społeczności i urządzeń'
        )) ?: $this->publicName;
        $this->publicEyebrow = trim((string) ($config['public_eyebrow'] ?? 'Software dla społeczności'));
        $this->publicMetaDescription = trim((string) (
            $config['public_meta_description']
            ?? 'SyntaxDevTeam tworzy pluginy Minecraft, boty Discord, aplikacje Android i narzędzia backendowe.'
        ));
        $this->publicMetaKeywords = trim((string) ($config['public_meta_keywords'] ?? ''));
        $this->publicMetaAuthor = trim((string) ($config['public_meta_author'] ?? $this->publicName));
        $robots = trim((string) ($config['public_meta_robots'] ?? 'index, follow, max-image-preview:large'));
        $this->publicMetaRobots = in_array($robots, [
            'index, follow',
            'index, follow, max-image-preview:large',
            'noindex, nofollow',
        ], true) ? $robots : 'index, follow, max-image-preview:large';
        $locale = trim((string) ($config['public_locale'] ?? 'pl_PL'));
        $this->publicLocale = preg_match('/^[a-z]{2}_[A-Z]{2}$/', $locale) === 1 ? $locale : 'pl_PL';
        $this->publicLanguage = str_replace('_', '-', $this->publicLocale);
        $socialImageUrl = trim((string) ($config['public_social_image_url'] ?? ''));
        $this->publicSocialImageUrl = $this->isSafePublicAssetUrl($socialImageUrl) ? $socialImageUrl : '';
        $this->publicSocialImageAlt = trim((string) ($config['public_social_image_alt'] ?? 'Logo SyntaxDevTeam'));
        $twitterSite = ltrim(trim((string) ($config['public_twitter_site'] ?? '')), '@');
        $this->publicTwitterSite = preg_match('/^[A-Za-z0-9_]{1,15}$/', $twitterSite) === 1 ? $twitterSite : '';
        $themeColor = strtolower(trim((string) ($config['public_theme_color'] ?? '#030c1d')));
        $this->publicThemeColor = preg_match('/^#[0-9a-f]{6}$/', $themeColor) === 1 ? $themeColor : '#030c1d';
        $this->publicGoogleSiteVerification = $this->verificationToken(
            (string) ($config['public_google_site_verification'] ?? '')
        );
        $this->publicBingSiteVerification = $this->verificationToken(
            (string) ($config['public_bing_site_verification'] ?? '')
        );
        $path = '/' . ltrim(trim((string) ($config['public_path'] ?? '/')), '/');
        $this->publicPath = preg_match('#^/[A-Za-z0-9/%._~-]*$#', $path) === 1 ? rtrim($path, '/') ?: '/' : '/';
        $this->footerSettings = new \SyntaxDevTeam\Cms\Core\PublicFooterSettings($config);
        $this->publicFooterText = trim((string) (
            $config['public_footer_text']
            ?? 'Projektowane modułowo. Rozwijane świadomie.'
        ));
        $faviconPath = rtrim(trim((string) ($config['public_favicon_path'] ?? '')), '/');
        $this->publicFaviconPath = preg_match('#^/[A-Za-z0-9/_-]+$#', $faviconPath) === 1
            ? $faviconPath
            : '';
        $faviconVersion = trim((string) ($config['public_favicon_version'] ?? ''));
        $this->publicFaviconVersion = ctype_digit($faviconVersion) ? $faviconVersion : '';
        $this->configureAdSense($config);
        $fastStatsSiteKey = trim((string) ($config['public_faststats_site_key'] ?? ''));
        $this->publicFastStatsSiteKey = preg_match('/^[A-Za-z0-9._:-]{8,160}$/', $fastStatsSiteKey) === 1
            ? $fastStatsSiteKey
            : '';
        $this->publicFastStatsEnabled = $this->enabledSetting($config, 'public_faststats_enabled')
            && $this->publicFastStatsSiteKey !== '';
        $this->publicFastStatsCookieless = $this->enabledSetting($config, 'public_faststats_cookieless', true);
        $this->publicFastStatsWebVitals = $this->enabledSetting($config, 'public_faststats_web_vitals', true);
        $this->publicFastStatsErrorTracking = $this->enabledSetting($config, 'public_faststats_error_tracking', true);
        $this->publicFastStatsSessionReplays = $this->enabledSetting($config, 'public_faststats_session_replays');
        $this->publicFastStatsDebug = $this->enabledSetting($config, 'public_faststats_debug');
    }


    public function start_collapsible_section(string $title, string $description = '', bool $open = false): void
    {
        echo '<details class="catalog-category"' . ($open ? ' open' : '') . '><summary>';
        echo '<span class="catalog-category-heading">' . $this->collapsibleSectionIcon($title);
        echo '<span><strong>' . $this->escape($title) . '</strong>';
        if ($description !== '') {
            echo '<small>' . $this->escape($description) . '</small>';
        }
        echo '</span></span><span class="catalog-category-hint" aria-hidden="true"><span class="when-closed">Expand</span><span class="when-open">Collapse</span> <span class="catalog-category-chevron">⌄</span></span></summary>';
        echo '<div class="catalog-category-content">';
    }

    private function collapsibleSectionIcon(string $title): string
    {
        $name = strtolower($title);
        $kind = match (true) {
            str_contains($name, 'minecraft'), str_contains($name, 'plugin') => 'cube',
            str_contains($name, 'android') => 'android',
            str_contains($name, 'web'), str_contains($name, 'stron') => 'browser',
            str_contains($name, 'desktop'), str_contains($name, 'pulpit') => 'desktop',
            default => 'folder',
        };
        $shape = match ($kind) {
            'cube' => '<path d="m12 3 9 5v8l-9 5-9-5V8l9-5Z M3 8l9 5 9-5 M12 13v8 M7.5 5.5l9 5"/>',
            'android' => '<path d="m7 3-1-2m11 2 1-2 M5 9a7 7 0 0 1 14 0v8H5V9Z M5 9h14 M2 10v6m20-6v6 M8 17v4m8-4v4"/><path d="M9 6h.01M15 6h.01" stroke-width="3"/>',
            'browser' => '<rect x="2" y="3" width="20" height="18" rx="3"/><path d="M2 8h20 M6 5.5h.01M9 5.5h.01 M10 12l-3 3 3 3m4-6 3 3-3 3"/>',
            'desktop' => '<rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8 M12 17v4 M6 7l3 3-3 3m6 0h5"/>',
            default => '<path d="M3 7V5a2 2 0 0 1 2-2h5l2 3h7a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7Z"/>',
        };
        return '<span class="catalog-category-icon" data-category-icon="' . $kind . '" aria-hidden="true">'
            . '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" focusable="false">'
            . $shape . '</svg></span>';
    }

    public function end_collapsible_section(): void
    {
        echo '</div></details>';
    }


    public function render_line_chart(array $points, string $label): void
    {
        $points = array_values(array_filter($points, static fn (mixed $point): bool => is_array($point) && isset($point['label']) && is_numeric($point['value'] ?? null)));
        if ($points === []) { $this->render_alert('Brak danych do narysowania wykresu.', 'info'); return; }
        $this->require_asset('charts');
        $values = array_map(static fn (array $point): float => (float) $point['value'], $points);
        $min = min($values); $max = max($values); $range = max(1.0, $max - $min); $count = count($points);
        $average = is_numeric($points[0]['average'] ?? null) ? (float) $points[0]['average'] : null;
        $averageY = $average !== null ? round(196 - (($average - $min) / $range) * 172, 2) : null;
        $coordinates = [];
        foreach ($values as $index => $value) { $coordinates[] = round(24 + ($count === 1 ? 296 : $index * 592 / ($count - 1)), 2) . ',' . round(196 - (($value - $min) / $range) * 172, 2); }
        $payload = json_encode($points, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?: '[]';
        $chartId = 'amchart-line-' . substr(hash('sha256', $label . $payload), 0, 12);
        echo '<figure class="line-chart" role="group" aria-label="' . $this->escape($label) . '"><div id="' . $chartId . '" class="amchart-host amchart-line" data-amchart="line" data-chart-label="' . $this->escape($label) . '" data-chart-payload="' . $this->escape($payload) . '" hidden></div><div class="chart-fallback"><svg viewBox="0 0 640 220" role="img" aria-labelledby="line-chart-title-' . substr(hash('sha256', $label), 0, 10) . '">';
        echo '<title id="line-chart-title-' . substr(hash('sha256', $label), 0, 10) . '">' . $this->escape($label) . '</title><line x1="24" y1="196" x2="616" y2="196" class="line-chart-axis"/>';
        if ($averageY !== null) { echo '<line x1="24" y1="' . $averageY . '" x2="616" y2="' . $averageY . '" class="line-chart-average"/>'; }
        echo '<polyline points="' . implode(' ', $coordinates) . '" class="line-chart-series"/></svg>';
        echo '<figcaption><span>' . $this->escape((string) $points[0]['label']) . '</span><strong>' . $this->escape($label) . ' (' . $this->escape((string) $min) . '-' . $this->escape((string) $max) . ')' . ($average !== null ? ' · Średnia ' . $this->escape((string) $average) : '') . '</strong><span>' . $this->escape((string) $points[array_key_last($points)]['label']) . '</span></figcaption></div></figure>';
    }


    public function render_geo_map(array $points, string $label): void
    {
        $points = array_values(array_filter($points, static fn (mixed $point): bool => is_array($point)
            && is_numeric($point['latitude'] ?? null) && is_numeric($point['longitude'] ?? null)
            && is_numeric($point['value'] ?? null) && trim((string) ($point['label'] ?? '')) !== ''
            && (float) $point['latitude'] >= -90 && (float) $point['latitude'] <= 90
            && (float) $point['longitude'] >= -180 && (float) $point['longitude'] <= 180));
        if ($points === []) { $this->render_alert('Brak współrzędnych geolokalizacji w wybranym zakresie.', 'info'); return; }
        $this->require_asset('charts');
        $payload = json_encode($points, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?: '[]';
        $chartId = 'amchart-map-' . substr(hash('sha256', $label . $payload), 0, 12);
        echo '<figure class="geo-map" role="group" aria-label="' . $this->escape($label) . '"><div id="' . $chartId . '" class="amchart-host amchart-map" data-amchart="map" data-chart-label="' . $this->escape($label) . '" data-chart-payload="' . $this->escape($payload) . '" hidden></div><div class="chart-fallback"><p>Interaktywna mapa wymaga załadowania biblioteki wykresów.</p><ul class="geo-map-fallback">';
        foreach (array_slice($points, 0, 20) as $point) { echo '<li><span>' . $this->escape((string) $point['label']) . '</span><strong>' . $this->escape((string) max(1, (int) $point['value'])) . '</strong></li>'; }
        echo '</ul></div><figcaption><span class="geo-map-legend-dot" aria-hidden="true"></span>Kolor kraju i rozmiar punktu odpowiadają liczbie serwerów.</figcaption></figure>';
    }


    public function start_admin_panel_grid(string $variant = 'balanced'): void
    {
        $variant = preg_replace('/[^a-z0-9_-]/i', '', $variant) ?: 'balanced';
        if (in_array($variant, ['settings', 'metrics'], true)) {
            $asset = '/templates/shared/assets/css/admin-' . $variant . '.css';
            $version = (int) filemtime(dirname(__DIR__, 2) . $asset);
            echo '<link rel="stylesheet" href="' . $asset . '?v=' . $version . '">';
        }
        echo '<div class="admin-panel-grid admin-panel-grid-' . $this->escape($variant) . '">';
    }




    /**
     * @param array{
     *     key: string,
     *     type: string,
     *     eyebrow: string,
     *     acrostic_words: string,
     *     title: string,
     *     content_html: string,
     *     content_format: string,
     *     layout: string,
     *     button_label: string,
     *     button_url: string,
     *     items: list<array{
     *         label: string,
     *         title: string,
     *         content: string,
     *         content_format: string,
     *         item_kind: string,
     *         icon_key: string,
     *         button_label: string,
     *         button_url: string,
     *         variant: string,
     *         width: string,
     *         page_slug: string
     *     }>
     * } $section
     */
    private function legacyRenderHomepageHero(array $section, bool $authenticated): void
    {
        $content = (new ContentRenderer())->render($section['content_html'], $section['content_format']);
        $asideWidgets = is_array($section['widgets_aside'] ?? null) ? $section['widgets_aside'] : [];
        $hasAside = $asideWidgets !== [];

        echo '<header id="' . $this->escape($section['key']) . '" class="home-hero">';
        echo '<div class="home-hero-brand-mark" aria-hidden="true">';
        $heroLogo = $this->asset('img/brand/hero-syntaxdevteam-logo.png');
        echo '<img src="' . $heroLogo . '" alt="" width="1304" height="1080" loading="lazy" decoding="async" fetchpriority="low">';
        foreach (['cyan', 'red'] as $channel) {
            echo '<img class="hero-glitch-channel hero-glitch-' . $channel . '" src="' . $heroLogo
                . '" alt="" width="1304" height="1080" loading="lazy" decoding="async">';
        }
        echo '</div><div class="hero-signal" aria-hidden="true"><div class="hero-signal-code">';
        // Decorative source fragments only: never expose runtime data or configuration.
        $signalCode = [
            'namespace SyntaxDevTeam; // build something that matters',
            '$portal->boot(); $router->dispatch($request); // SYSTEM ONLINE',
            'public function render(ThemeInterface $theme): void {',
            '  $modules->register($registry); $events->dispatch("ready");',
            '  return $cache->remember("public.home", $renderer);',
            '} // Core -> Modules -> Templates // 01010011 01000100 01010100',
        ];
        for ($line = 0; $line < 24; ++$line) {
            echo '<span data-code="' . $this->escape($signalCode[$line % count($signalCode)]) . '"></span>';
        }
        echo '</div></div>';
        echo '<div class="container py-5">';
        echo '<div class="row align-items-center g-5"><div class="' . ($hasAside ? 'col-lg-7' : 'col-12') . ' reveal is-visible">';
        if ($section['eyebrow'] !== '') {
            echo '<p class="eyebrow">' . $this->escape($section['eyebrow']) . '</p>';
        }
        $acrosticWords = (string) ($section['acrostic_words'] ?? '');
        if ($section['layout'] === 'split' && trim($acrosticWords) !== '') {
            $this->renderHomepageAcrostic($acrosticWords);
        } else {
            echo '<h1 class="home-title fw-bold">' . $this->homepageHeading($section['title']) . '</h1>';
        }
        echo '<div class="home-lead managed-home-content mt-4">' . $content . '</div>';
        echo '<div class="hero-actions mt-4">';
        $this->renderHomepageButtons($this->homepageButtons($section), 'btn btn-primary btn-lg');
        echo '</div></div>';
        if ($hasAside) {
            echo '<div class="col-lg-5 reveal is-visible"><div class="hero-widget-stack">';
            foreach ($asideWidgets as $widget) {
                $this->renderHomepageWidget($widget, $authenticated);
            }
            echo '</div>';
            echo '</div>';
        }
        echo '</div></div></header>';
    }


    /** @param array<string, mixed> $widget */
    private function legacyRenderHomepageWidget(array $widget, bool $authenticated): void
    {
        if (($widget['type'] ?? '') === 'terminal') {
            $this->renderHomepageTerminalWidget($widget, $authenticated);
            return;
        }
        if (($widget['type'] ?? '') === 'uptime') {
            $this->renderHomepageUptimeWidget($widget);
            return;
        }
        $title = trim((string) ($widget['title'] ?? '')) ?: (string) ($widget['name'] ?? 'Widget');
        $content = (new ContentRenderer())->render(
            (string) ($widget['content'] ?? ''),
            (string) ($widget['content_format'] ?? 'html')
        );
        echo '<article class="showcase-card managed-card reveal is-visible" data-widget="' . $this->escape((string) ($widget['key'] ?? 'card')) . '">';
        echo '<p class="managed-card-label">WIDGET</p><h3>' . $this->escape($title) . '</h3>';
        if ($content !== '') {
            echo '<div class="managed-home-content text-secondary">' . $content . '</div>';
        }
        $href = $this->safeHref((string) ($widget['button_url'] ?? ''));
        if ($href !== '' && trim((string) ($widget['button_label'] ?? '')) !== '') {
            echo '<a class="btn btn-outline-light" href="' . $this->escape($href) . '">';
            echo $this->escape((string) $widget['button_label']) . '</a>';
        }
        echo '</article>';
    }


    /**
     * @param array{
     *     key: string,
     *     type: string,
     *     eyebrow: string,
     *     acrostic_words: string,
     *     title: string,
     *     content_html: string,
     *     content_format: string,
     *     layout: string,
     *     button_label: string,
     *     button_url: string,
     *     items: list<array{
     *         label: string,
     *         title: string,
     *         content: string,
     *         content_format: string,
     *         item_kind: string,
     *         icon_key: string,
     *         button_label: string,
     *         button_url: string,
     *         variant: string,
     *         width: string,
     *         page_slug: string
     *     }>
     * } $section
     */
    private function legacyRenderHomepageSection(array $section): void
    {
        if (($section['layout'] ?? '') === 'technologies') {
            $this->renderTechnologyStrip($section);
            return;
        }
        if (($section['layout'] ?? '') === 'link_strip') {
            $this->renderLinkStrip($section);
            return;
        }
        $layouts = ['full', 'split', 'columns', 'accent', 'contact'];
        $layout = in_array($section['layout'], $layouts, true) ? $section['layout'] : 'full';
        $content = (new ContentRenderer())->render($section['content_html'], $section['content_format']);
        $sectionButtons = $this->homepageButtons($section);

        echo '<section id="' . $this->escape($section['key']) . '" class="home-section managed-home-section">';
        echo '<div class="container">';

        if ($layout === 'contact') {
            $this->renderContactLayout($section, $content);
            echo '</div></section>';
            return;
        }

        if ($section['type'] === 'cta') {
            echo '<div class="contact-panel reveal"><div>';
            if ($section['eyebrow'] !== '') {
                echo '<p class="eyebrow mb-2">' . $this->escape($section['eyebrow']) . '</p>';
            }
            echo '<h2 class="h1 fw-bold">' . $this->homepageHeading($section['title']) . '</h2>';
            echo '<div class="managed-home-content text-secondary mb-0">' . $content . '</div></div>';
            $this->renderHomepageButtons($sectionButtons, 'btn btn-primary btn-lg');
            echo '</div></div></section>';
            return;
        }

        if ($layout === 'columns' && $section['items'] !== []) {
            echo '<div class="home-heading reveal">';
            if ($section['eyebrow'] !== '') {
                echo '<p class="eyebrow">' . $this->escape($section['eyebrow']) . '</p>';
            }
            echo '<h2 class="fw-bold">' . $this->homepageHeading($section['title']) . '</h2>';
            if ($content !== '') {
                echo '<div class="managed-home-content mt-3">' . $content . '</div>';
            }
            echo '</div><div class="managed-card-grid">';
            foreach ($section['items'] as $index => $item) {
                $variant = in_array($item['variant'], ['primary', 'violet', 'neutral'], true)
                    ? $item['variant']
                    : 'neutral';
                $width = $item['width'] === 'wide' ? 'wide' : 'standard';
                $itemButtons = $this->homepageButtons($item);
                if ($item['page_slug'] !== '') {
                    $firstLabel = $itemButtons[0]['label'] ?? ($item['button_label'] !== '' ? strtok($item['button_label'], "\n") : 'Read more');
                    $itemButtons = [[
                        'label' => $firstLabel,
                        'url' => '/p/' . rawurlencode($item['page_slug']),
                    ], ...array_slice($itemButtons, 1)];
                }
                echo '<article class="showcase-card managed-card managed-card-' . $width . ' reveal" ';
                echo 'data-variant="' . $variant . '" data-number="';
                echo str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) . '">';
                if ($item['label'] !== '') {
                    echo '<p class="managed-card-label">' . $this->escape($item['label']) . '</p>';
                }
                echo '<h3>' . $this->escape($item['title']) . '</h3>';
                $itemContent = (new ContentRenderer())->render($item['content'], $item['content_format']);
                if ($itemContent !== '' && !str_contains($itemContent, '<')) {
                    $itemContent = '<p>' . nl2br($this->escape($itemContent)) . '</p>';
                }
                echo '<div class="text-secondary rich-content">' . $itemContent . '</div>';
                $this->renderHomepageButtons($itemButtons, 'btn btn-outline-light');
                echo '</article>';
            }
            echo '</div>';
            if ($sectionButtons !== []) {
                echo '<div class="managed-section-actions d-flex flex-wrap gap-2 mt-4">';
                $this->renderHomepageButtons($sectionButtons, 'btn btn-outline-light');
                echo '</div>';
            }
            echo '</div></section>';
            return;
        }

        echo '<div class="managed-home-layout managed-home-layout-' . $layout . ' reveal">';
        echo '<div class="home-heading mb-0">';
        if ($section['eyebrow'] !== '') {
            echo '<p class="eyebrow">' . $this->escape($section['eyebrow']) . '</p>';
        }
        echo '<h2 class="fw-bold">' . $this->homepageHeading($section['title']) . '</h2></div>';
        echo '<div class="managed-home-content">' . $content;
        if ($sectionButtons !== []) {
            echo '<p class="mt-4 mb-0 d-flex flex-wrap gap-2">';
            $this->renderHomepageButtons($sectionButtons, 'btn btn-outline-light');
            echo '</p>';
        }
        echo '</div></div></div></section>';
    }


    private function renderTeamChips(array $items, string $class): void
    {
        $chips = [];
        foreach ($items as $item) {
            $label = trim((string) $item);
            if ($label !== '') {
                $chips[] = $label;
            }
        }
        if ($chips === []) {
            return;
        }
        echo '<div class="' . $this->escape($class) . '">';
        foreach ($chips as $chip) {
            echo '<span>' . $this->escape($chip) . '</span>';
        }
        echo '</div>';
    }


    private function referenceHeroLogo(): string
    {
        return $this->asset('img/brand/hero-syntaxdevteam-logo.png');
    }

    private function asset(string $relativePath): string
    {
        $relativePath = ltrim($relativePath, '/');
        $file = __DIR__ . '/assets/' . $relativePath;
        $version = is_file($file) ? (string) filemtime($file) : '1';

        return '/templates/glassnight/assets/' . $relativePath . '?v=' . rawurlencode($version);
    }

}
