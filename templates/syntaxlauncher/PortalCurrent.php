<?php

declare(strict_types=1);

namespace SyntaxDevTeam\Cms\Templates\SyntaxlauncherTheme;

use SyntaxDevTeam\Cms\Core\ContentRenderer;
use SyntaxDevTeam\Cms\Templates\Shared\AdminCatalogComponentsTrait;
use SyntaxDevTeam\Cms\Core\RichTextSanitizer;
use SyntaxDevTeam\Cms\Core\ThemeInterface;

final class Theme implements \SyntaxDevTeam\Cms\Core\PublicSearchThemeInterface, \SyntaxDevTeam\Cms\Core\PublicAnalyticsThemeInterface, \SyntaxDevTeam\Cms\Core\AdminStatusThemeInterface, \SyntaxDevTeam\Cms\Core\AdminWorkspaceThemeInterface, \SyntaxDevTeam\Cms\Core\RecruitmentThemeInterface, \SyntaxDevTeam\Cms\Core\BotControlThemeInterface, \SyntaxDevTeam\Cms\Core\CodeExamplesThemeInterface, \SyntaxDevTeam\Cms\Core\ApiReferenceThemeInterface, \SyntaxDevTeam\Cms\Core\DocumentHeaderThemeInterface, \SyntaxDevTeam\Cms\Core\ScheduleNoticeThemeInterface, \SyntaxDevTeam\Cms\Core\ScheduleThemeInterface, \SyntaxDevTeam\Cms\Core\PhotoCollectionThemeInterface, \SyntaxDevTeam\Cms\Core\QuestionCollectionThemeInterface, \SyntaxDevTeam\Cms\Core\PlayerShowcaseThemeInterface, \SyntaxDevTeam\Cms\Core\DocumentationThemeInterface, \SyntaxDevTeam\Cms\Core\TaskListThemeInterface, \SyntaxDevTeam\Cms\Core\AssetManagerThemeInterface, \SyntaxDevTeam\Cms\Core\TextWorkspaceThemeInterface, \SyntaxDevTeam\Cms\Core\ArticleThemeInterface, \SyntaxDevTeam\Cms\Core\ProjectCatalogThemeInterface, \SyntaxDevTeam\Cms\Core\TeamDirectoryThemeInterface, \SyntaxDevTeam\Cms\Core\BuildCatalogThemeInterface, \SyntaxDevTeam\Cms\Core\TranslationCenterThemeInterface, \SyntaxDevTeam\Cms\Core\GeneratorThemeInterface, \SyntaxDevTeam\Cms\Core\RoleGeneratorThemeInterface, \SyntaxDevTeam\Cms\Core\TestLabThemeInterface, \SyntaxDevTeam\Cms\Core\DatabaseWorkspaceThemeInterface, ThemeInterface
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
    use Components;
    use FlightLayout;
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
        $themeColor = strtolower(trim((string) ($config['public_theme_color'] ?? '#080c12')));
        $this->publicThemeColor = preg_match('/^#[0-9a-f]{6}$/', $themeColor) === 1 ? $themeColor : '#080c12';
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

    public function render_homepage(array $sections, array $pages, bool $authenticated): void
    {
        $this->publicAuthenticated = $authenticated;
        $pageTitle = $this->publicDefaultTitle;
        echo '<!doctype html><html lang="' . $this->escape($this->publicLanguage) . '" data-bs-theme="dark"><head>';
        echo '<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
        echo '<meta name="description" content="' . $this->escape($this->publicMetaDescription) . '">';
        if ($this->publicMetaKeywords !== '') {
            echo '<meta name="keywords" content="' . $this->escape($this->publicMetaKeywords) . '">';
        }
        echo '<title>' . $this->escape($pageTitle) . '</title>';
        $this->renderBrandHead($pageTitle, $this->publicMetaDescription);
        echo '<link href="/templates/shared/assets/vendor/bootstrap/5.3.8/bootstrap.min.css" rel="stylesheet" ';
        echo 'integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">';
        echo '<link rel="stylesheet" href="' . $this->asset('css/stylebook.css') . '">';
        echo '<link rel="stylesheet" href="' . $this->asset('css/homepage.css') . '">';
        $this->renderPrivacyStyles();
        $this->flightHead();
        echo '</head>';
        echo '<body class="sl-portal" hx-boost="false">';
        echo '<div class="site-grid" aria-hidden="true"></div><a class="visually-hidden-focusable skip-link" href="#content">Przejdź do treści</a>';
        $this->flightOpen(true);
        $this->renderPublicNavbar($pages, $authenticated, $sections, true);
        echo '<main id="content" tabindex="-1">';
        $heroRendered = false;
        foreach ($sections as $section) {
            $this->renderHomepageWidgetArea($section['widgets_before'] ?? [], $authenticated);
            if ($section['type'] === 'hero' && !$heroRendered) {
                $this->renderHomepageHero($section, $authenticated);
                $heroRendered = true;
            } else {
                $this->renderHomepageSection($section);
            }
            $this->renderHomepageWidgetArea($section['widgets_after'] ?? [], $authenticated);
        }

        echo '</main></div></div>';
        $this->renderPublicFooter($pages);
        $this->flightClose();
        $this->renderPrivacyNotice($pages);
        echo '<meta name="htmx-config" content=\'{"includeIndicatorStyles":false}\'>';
        echo '<script src="/templates/shared/assets/vendor/htmx/2.0.6/htmx.min.js" crossorigin="anonymous"></script>';
        echo '<script src="/templates/shared/assets/vendor/bootstrap/5.3.8/bootstrap.bundle.min.js" ';
        echo 'integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>';
        echo '<script src="' . $this->flightAsset('widgets.js') . '"></script>';
        $this->flightScripts();
        $this->renderFastStatsScript(true, true);
        $this->render_schedule_notice();
        echo '</body></html>';
    }

    public function end_page(): void
    {
        echo '</main></div></div>';
        $this->renderPublicFooter($this->publicNavigation);
        $this->flightClose();
        $this->renderPrivacyNotice($this->publicNavigation);
        echo '<meta name="htmx-config" content=\'{"includeIndicatorStyles":false}\'>';
        echo '<script src="/templates/shared/assets/vendor/htmx/2.0.6/htmx.min.js" crossorigin="anonymous"></script>';
        echo '<script src="/templates/shared/assets/vendor/bootstrap/5.3.8/bootstrap.bundle.min.js" ';
        echo 'integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>';
        echo '<script src="' . $this->flightAsset('widgets.js') . '"></script>';
        $this->flightScripts();
        if (isset($this->requiredAssets['charts'])) {
            $chartsFile = dirname(__DIR__) . '/shared/assets/js/admin-charts.js';
            $chartsVersion = is_file($chartsFile) ? (string) filemtime($chartsFile) : '1';
            echo '<script src="/templates/shared/assets/js/admin-charts.js?v=' . $this->escape($chartsVersion) . '"></script>';
        }
        $this->renderFastStatsScript($this->currentPageIndexable, true);
        $this->render_schedule_notice();
        echo '</body></html>';
    }

    public function render_button(string $label, string $href, string $variant = 'primary'): void
    {
        $variant = $this->buttonVariant($variant);
        $fullPageNavigation = $this->publicStandalone
            || str_starts_with($href, '/admin')
            || str_starts_with($href, 'index.php?route=/admin')
            || str_starts_with($href, '/files/download?')
            || str_contains($href, '#');

        echo '<a class="btn btn-' . $variant . '" href="' . $this->escape($href) . '"'
            . ($fullPageNavigation ? ' hx-boost="false"' : '') . '>';
        echo $this->escape($label) . '</a>';
    }

    public function render_form(
        string $action,
        array $fields,
        string $submitLabel,
        string $csrfToken = '',
        string $method = 'post',
    ): void {
        $method = strtolower($method) === 'get' ? 'get' : 'post';
        $hasFile = array_any($fields, static fn (array $field): bool => ($field['type'] ?? '') === 'file');
        $formClass = $fields === [] ? 'showcase-card form-action-only' : 'showcase-card';
        echo '<form class="' . $formClass . '" action="' . $this->escape($action) . '" method="' . $method . '"';
        echo $this->publicStandalone ? ' hx-boost="false"' : '';
        echo $hasFile ? ' enctype="multipart/form-data"' : '';
        echo '>';

        if ($csrfToken !== '') {
            $this->csrf_field($csrfToken);
        }

        foreach ($fields as $field) {
            $name = $this->escape($field['name']);
            $fieldId = $this->escape((string) ($field['id'] ?? $field['name']));
            $label = $this->escape((string) ($field['label'] ?? ''));
            $type = $field['type'] ?? 'text';
            $rawValue = (string) ($field['value'] ?? '');
            $value = $this->escape($rawValue);
            $helpId = $fieldId . '-help';
            $controlAttributes = ($field['required'] ?? false) ? ' required' : '';
            if (isset($field['maxlength'])) {
                $controlAttributes .= ' maxlength="' . max(1, min(10000, (int) $field['maxlength'])) . '"';
            }
            foreach (['autocomplete', 'inputmode', 'placeholder', 'min', 'max', 'step', 'pattern'] as $attribute) {
                if (isset($field[$attribute]) && trim((string) $field[$attribute]) !== '') {
                    $controlAttributes .= ' ' . $attribute . '="' . $this->escape((string) $field[$attribute]) . '"';
                }
            }
            if (($field['help'] ?? '') !== '') {
                $controlAttributes .= ' aria-describedby="' . $helpId . '"';
            }
            $helpBadge = ($field['help'] ?? '') !== ''
                ? ' <span class="badge rounded-pill text-bg-secondary ms-2" title="' . $this->escape((string) $field['help']) . '" aria-hidden="true">?</span>'
                : '';

            if ($type === 'hidden') {
                echo '<input type="hidden" name="' . $name . '" value="' . $value . '">';
                continue;
            }

            if ($type === 'heading') {
                echo '<h3 class="form-section-heading">' . $label . '</h3>';
                continue;
            }

            if (in_array($type, ['checkbox', 'switch'], true)) {
                $checked = ($field['checked'] ?? false) ? ' checked' : '';
                $switchClass = $type === 'switch' ? ' form-switch' : '';
                echo '<div class="form-check' . $switchClass . ' mb-3">';
                echo '<input class="form-check-input" id="' . $fieldId . '" name="' . $name . '" type="checkbox" value="1"' . $checked . $controlAttributes . '>';
                echo '<label class="form-check-label" for="' . $fieldId . '">' . $label . $helpBadge . '</label>';
                if (($field['help'] ?? '') !== '') {
                    echo '<div class="form-text" id="' . $helpId . '">' . $this->escape((string) $field['help']) . '</div>';
                }
                echo '</div>';
                continue;
            }

            echo '<div class="mb-3' . (($field['width'] ?? '') === 'half' ? ' form-field-half' : '') . '">';
            if (in_array($type, ['richtext', 'checkbox_groups', 'option_cards', 'plugin_build_picker'], true)) {
                echo '<span class="form-label" id="' . $fieldId . '-label">' . $label . $helpBadge . '</span>';
            } else {
                echo '<label class="form-label" for="' . $fieldId . '">' . $label . $helpBadge . '</label>';
            }

            if ($type === 'richtext') {
                $formatName = $this->escape((string) ($field['format_name'] ?? $field['name'] . '_format'));
                $format = (new ContentRenderer())->normalizeFormat((string) ($field['format_value'] ?? 'html'));
                $safeValue = (new RichTextSanitizer())->sanitize($format === ContentRenderer::HTML ? $rawValue : '');
                echo '<div class="richtext-editor" data-richtext data-richtext-format="' . $format . '" ';
                echo 'data-richtext-upload-url="index.php?route=/admin/media/richtext-upload" ';
                echo 'data-richtext-token="' . $this->escape($csrfToken) . '">';
                if (($field['file_import'] ?? false) === true) {
                    $this->renderRichtextFileImport($fieldId);
                }
                if (($field['code_examples'] ?? false) === true) {
                    echo '<p><button type="button" class="editor-tool" data-richtext-python>＋ Przykład Python</button> '
                        . '<button type="button" class="editor-tool" data-richtext-kotlin>＋ Przykład Kotlin</button></p>';
                }
                echo '<div class="richtext-format-row"><div class="richtext-mode-switch" role="group" aria-label="Format źródłowy">';
                echo '<button class="editor-mode' . ($format === ContentRenderer::HTML ? ' is-active' : '') . '" type="button" ';
                echo 'data-richtext-mode="html">Edytor wizualny</button>';
                echo '<button class="editor-mode' . ($format === ContentRenderer::MARKDOWN ? ' is-active' : '') . '" type="button" ';
                echo 'data-richtext-mode="markdown">Markdown</button>';
                echo '<button class="editor-mode" type="button" data-richtext-mode="source">Kod HTML</button></div>';
                echo '<label class="richtext-format-label">Format zapisu<select class="form-select form-select-sm" ';
                echo 'name="' . $formatName . '" data-richtext-format-input>';
                echo '<option value="html"' . ($format === ContentRenderer::HTML ? ' selected' : '') . '>HTML</option>';
                echo '<option value="markdown"' . ($format === ContentRenderer::MARKDOWN ? ' selected' : '') . '>Markdown</option>';
                echo '</select></label></div>';
                echo '<div class="editor-toolbar" data-richtext-toolbar role="toolbar" aria-label="Formatowanie treści"';
                echo $format === ContentRenderer::MARKDOWN ? ' hidden' : '';
                echo '>';
                foreach ([
                    ['bold', 'B', 'Pogrubienie'],
                    ['italic', 'I', 'Kursywa'],
                    ['underline', 'U', 'Podkreślenie'],
                    ['insertUnorderedList', 'UL', 'Lista punktowana'],
                    ['insertOrderedList', 'OL', 'Lista numerowana'],
                ] as [$command, $caption, $ariaLabel]) {
                    echo '<button class="editor-tool" type="button" data-richtext-command="' . $command . '" aria-label="';
                    echo $ariaLabel . '">' . $caption . '</button>';
                }
                foreach (['p' => 'Akapit', 'h2' => 'Nagłówek 2', 'h3' => 'Nagłówek 3', 'blockquote' => 'Cytat'] as $tag => $caption) {
                    echo '<button class="editor-tool" type="button" data-richtext-block="' . $tag . '">';
                    echo $caption . '</button>';
                }
                echo '</div><div class="richtext-image-options" data-richtext-image-options>';
                echo '<button class="editor-tool" type="button" data-richtext-image-url>Obraz URL</button>';
                echo '<button class="editor-tool" type="button" data-richtext-image-upload>Obraz z dysku</button>';
                echo '<input type="file" class="visually-hidden" data-richtext-image-file accept="image/png,image/jpeg,image/webp,image/gif,image/svg+xml,.svg">';
                echo '<label>Rozmiar<select class="form-select form-select-sm" data-richtext-image-size>';
                foreach (['original' => 'Oryginalny', 'small' => 'Mały', 'medium' => 'Średni', 'large' => 'Duży', 'wide' => 'Pełna szerokość', 'custom' => 'Dokładnie'] as $optionValue => $optionLabel) {
                    echo '<option value="' . $optionValue . '"' . ($optionValue === 'original' ? ' selected' : '') . '>' . $optionLabel . '</option>';
                }
                echo '</select></label><label>Położenie<select class="form-select form-select-sm" data-richtext-image-align>';
                foreach (['none' => 'Brak pozycjonowania', 'center' => 'Wyśrodkowany', 'left' => 'Lewo w tekście', 'right' => 'Prawo w tekście'] as $optionValue => $optionLabel) {
                    echo '<option value="' . $optionValue . '"' . ($optionValue === 'none' ? ' selected' : '') . '>' . $optionLabel . '</option>';
                }
                echo '</select></label><label class="richtext-image-width">Szerokość <input class="form-control form-control-sm" type="text" value="24rem" placeholder="np. 12rem albo 320px" data-richtext-image-width>';
                echo '</label></div><div class="richtext-surface form-control" id="' . $fieldId . '-editor" contenteditable="true" ';
                echo 'data-richtext-surface aria-labelledby="' . $fieldId . '-label"';
                echo $format === ContentRenderer::MARKDOWN ? ' hidden' : '';
                echo '>' . $safeValue . '</div>';
                echo '<textarea class="richtext-markdown form-control" data-richtext-markdown rows="18" ';
                echo 'aria-labelledby="' . $fieldId . '-label"' . ($format === ContentRenderer::HTML ? ' hidden' : '') . '>';
                echo $format === ContentRenderer::MARKDOWN ? $value : '';
                echo '</textarea>';
                echo '<textarea class="visually-hidden" id="' . $fieldId . '" name="' . $name . '" data-richtext-input>';
                echo $value . '</textarea>';
                echo '<p class="form-text mb-0 mt-2" data-richtext-hint>';
                echo $format === ContentRenderer::MARKDOWN
                    ? 'Markdown + bezpieczny HTML: tabele, listy, kod, linki i obrazy. Kod dosłowny umieść w backtickach.'
                    : 'Tryb wizualny zapisuje kontrolowany HTML.';
                echo '</p></div>';
            } elseif ($type === 'textarea') {
                $rows = max(2, min(20, (int) ($field['rows'] ?? 5)));
                echo '<textarea class="form-control" id="' . $fieldId . '" name="' . $name . '" rows="' . $rows . '"';
                echo $controlAttributes . '>';
                echo $value . '</textarea>';
            } elseif ($type === 'select') {
                echo '<select class="form-select" id="' . $fieldId . '" name="' . $name . '"' . $controlAttributes . '>';
                foreach ($field['groups'] ?? [] as $groupLabel => $groupOptions) {
                    echo '<optgroup label="' . $this->escape((string) $groupLabel) . '">';
                    foreach ($groupOptions as $optionValue => $optionLabel) {
                        $selected = (string) $optionValue === ($field['value'] ?? '') ? ' selected' : '';
                        echo '<option value="' . $this->escape((string) $optionValue) . '"' . $selected . '>';
                        echo $this->escape((string) $optionLabel) . '</option>';
                    }
                    echo '</optgroup>';
                }
                foreach ($field['options'] ?? [] as $optionValue => $optionLabel) {
                    $selected = (string) $optionValue === ($field['value'] ?? '') ? ' selected' : '';
                    echo '<option value="' . $this->escape((string) $optionValue) . '"' . $selected . '>';
                    echo $this->escape($optionLabel) . '</option>';
                }
                echo '</select>';
            } elseif ($type === 'option_cards') {
                echo '<div class="admin-option-grid admin-option-grid-form" role="radiogroup" aria-labelledby="' . $fieldId . '-label">';
                foreach ($field['cards'] ?? [] as $option) {
                    $key = (string) ($option['key'] ?? '');
                    if ($key === '') {
                        continue;
                    }
                    $optionId = $fieldId . '-' . substr(hash('sha256', $key), 0, 10);
                    $preview = preg_replace('/[^a-z0-9_-]/i', '', (string) ($option['preview'] ?? 'default')) ?: 'default';
                    $checked = $key === $rawValue ? ' checked' : '';
                    echo '<label class="admin-option-card admin-option-choice" for="' . $optionId . '">';
                    echo '<input class="admin-option-input visually-hidden" id="' . $optionId . '" name="' . $name . '" type="radio" value="' . $this->escape($key) . '"' . $checked . $controlAttributes . '>';
                    echo '<span class="admin-option-preview admin-option-preview-' . $this->escape($preview) . '" aria-hidden="true">';
                    echo '<span></span><span></span><span></span></span>';
                    echo '<span><strong>' . $this->escape((string) ($option['label'] ?? $key)) . '</strong>';
                    echo '<small>' . $this->escape($key) . '</small>';
                    echo '<p>' . $this->escape((string) ($option['description'] ?? '')) . '</p></span>';
                    echo '</label>';
                }
                echo '</div>';
            } elseif ($type === 'plugin_build_picker') {
                $catalog = is_array($field['catalog'] ?? null) ? $field['catalog'] : [];
                echo '<div class="plugin-build-picker" data-plugin-build-picker aria-labelledby="' . $fieldId . '-label">';
                if ($catalog === []) {
                    echo '<p class="form-text mb-0">Brak lokalnych buildów pluginów SyntaxDevTeam.</p>';
                }
                foreach ($catalog as $projectName => $versions) {
                    if (!is_array($versions) || $versions === []) {
                        continue;
                    }
                    $projectId = $name . '-' . substr(hash('sha256', (string) $projectName), 0, 10);
                    echo '<fieldset class="permission-group plugin-build-picker__item" data-plugin-build-item>';
                    echo '<legend class="permission-group-header"><label class="form-check mb-0" for="' . $projectId . '">';
                    echo '<input class="form-check-input" id="' . $projectId . '" type="checkbox" data-plugin-build-enable>';
                    echo '<span class="form-check-label">' . $this->escape((string) $projectName) . '</span></label></legend>';
                    echo '<div class="plugin-build-picker__controls">';
                    echo '<label>Wersja<select class="form-select" data-plugin-build-version disabled>';
                    foreach ($versions as $versionLabel => $builds) {
                        echo '<option value="' . $this->escape((string) $versionLabel) . '">' . $this->escape((string) $versionLabel) . '</option>';
                    }
                    echo '</select></label><label>Build / kanał<select class="form-select" name="' . $name . '[]" data-plugin-build-select disabled>';
                    foreach ($versions as $versionLabel => $builds) {
                        foreach (is_array($builds) ? $builds : [] as $buildId => $buildLabel) {
                            echo '<option value="' . $this->escape((string) $buildId) . '" data-plugin-build-version-value="' . $this->escape((string) $versionLabel) . '">';
                            echo $this->escape((string) $buildLabel) . '</option>';
                        }
                    }
                    echo '</select></label></div></fieldset>';
                }
                echo '</div>';
            } elseif ($type === 'multiselect') {
                $selectedValues = array_map('strval', $field['values'] ?? []);
                $size = max(3, min(12, count($field['options'] ?? [])));
                echo '<select class="form-select" id="' . $fieldId . '" name="' . $name . '[]" multiple size="' . $size . '">';
                foreach ($field['options'] ?? [] as $optionValue => $optionLabel) {
                    $selected = in_array((string) $optionValue, $selectedValues, true) ? ' selected' : '';
                    echo '<option value="' . $this->escape((string) $optionValue) . '"' . $selected . '>';
                    echo $this->escape($optionLabel) . '</option>';
                }
                echo '</select>';
            } elseif ($type === 'checkbox_groups') {
                $selectedValues = array_map('strval', $field['values'] ?? []);
                echo '<div class="permission-groups" aria-labelledby="' . $fieldId . '-label">';
                foreach ($field['groups'] ?? [] as $groupLabel => $options) {
                    $groupId = $name . '-' . substr(hash('sha256', (string) $groupLabel), 0, 10);
                    echo '<fieldset class="permission-group" data-checkbox-group>';
                    echo '<legend class="permission-group-header">';
                    echo '<span>' . $this->escape((string) $groupLabel) . '</span>';
                    echo '<span class="permission-group-tools">';
                    echo '<span class="permission-group-count" data-checkbox-group-count></span>';
                    echo '<button class="btn btn-sm btn-outline-light" type="button" data-checkbox-group-set="all">Zaznacz wszystkie</button>';
                    echo '<button class="btn btn-sm btn-outline-secondary" type="button" data-checkbox-group-set="none">Wyczyść</button>';
                    echo '</span></legend><div class="permission-group-options">';
                    foreach ($options as $optionValue => $optionLabel) {
                        $optionId = $groupId . '-' . substr(hash('sha256', (string) $optionValue), 0, 10);
                        $checked = in_array((string) $optionValue, $selectedValues, true) ? ' checked' : '';
                        echo '<label class="permission-option" for="' . $optionId . '">';
                        echo '<input class="form-check-input" id="' . $optionId . '" name="' . $name;
                        echo '[]" type="checkbox" value="' . $this->escape((string) $optionValue) . '"' . $checked . '>';
                        echo '<span><strong>' . $this->escape((string) $optionLabel) . '</strong>';
                        echo '<small>' . $this->escape((string) $optionValue) . '</small></span></label>';
                    }
                    echo '</div></fieldset>';
                }
                echo '</div>';
            } elseif ($type === 'file') {
                $accept = isset($field['accept']) ? ' accept="' . $this->escape((string) $field['accept']) . '"' : '';
                echo '<div class="file-dropzone">';
                echo '<input class="form-control" id="' . $fieldId . '" name="' . $name . '" type="file"' . $accept . $controlAttributes . '>';
                echo '<span>Przeciągnij i upuść plik albo wybierz go z dysku.</span></div>';
            } else {
                $allowedTypes = ['text', 'email', 'password', 'number', 'url', 'date', 'datetime-local', 'color'];
                $type = in_array($type, $allowedTypes, true) ? $type : 'text';
                $class = $type === 'color' ? 'form-control form-control-color' : 'form-control';
                echo '<input class="' . $class . '" id="' . $fieldId . '" name="' . $name . '" type="' . $type;
                echo '" value="' . $value . '"' . $controlAttributes . '>';
            }

            if (($field['help'] ?? '') !== '') {
                echo '<div class="form-text" id="' . $helpId . '">' . $this->escape((string) $field['help']) . '</div>';
            }
            echo '</div>';
        }

        echo '<button class="btn btn-primary" type="submit">' . $this->escape($submitLabel) . '</button></form>';
    }

    public function start_admin_page(string $title, array $menuItems, string $activePath, array $user): void
    {
        echo '<!doctype html><html lang="pl" data-bs-theme="dark"><head>';
        echo '<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
        echo '<meta name="description" content="Panel administracyjny miniPORTAL">';
        $this->renderBrandHead('', '', false);
        echo '<title>' . $this->escape($title) . ' - miniPORTAL Admin</title>';
        echo '<link href="/templates/shared/assets/vendor/bootstrap/5.3.8/bootstrap.min.css" rel="stylesheet" ';
        echo 'integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">';
        echo '<link rel="stylesheet" href="' . $this->asset('css/stylebook.css') . '">';
        echo '<link rel="stylesheet" href="' . $this->asset('css/admin.css') . '">';
        echo '<link rel="stylesheet" href="' . $this->adminWorkspaceAsset('css/admin-workspace.css') . '">';
        if (isset($this->requiredAssets['admin_catalog'])) {
            $catalogStyles = dirname(__DIR__) . '/shared/assets/css/admin-catalog.css';
            echo '<link rel="stylesheet" href="/templates/shared/assets/css/admin-catalog.css?v=';
            echo $this->escape(is_file($catalogStyles) ? (string) filemtime($catalogStyles) : '1') . '">';
        }
        if (isset($this->requiredAssets['minecraft_console'])) {
            echo '<link rel="stylesheet" href="/templates/shared/assets/vendor/codemirror/5.65.20/codemirror.min.css">';
            $consoleStylesFile = dirname(__DIR__) . '/shared/assets/css/minecraft-console.css';
            $consoleStylesVersion = is_file($consoleStylesFile) ? (string) filemtime($consoleStylesFile) : '1';
            echo '<link rel="stylesheet" href="/templates/shared/assets/css/minecraft-console.css?v='
                . $this->escape($consoleStylesVersion) . '">';
        }
        echo '<link rel="stylesheet" href="' . $this->asset('css/minecraft.css') . '">';
        echo '</head><body class="admin-stylebook admin-workspace-v2 minecraft-theme"><div class="site-grid" aria-hidden="true"></div>';
        echo '<a class="visually-hidden-focusable skip-link" href="#admin-main">Przejdź do treści panelu</a>';
        echo '<div class="offcanvas offcanvas-start text-bg-dark" tabindex="-1" id="adminMobileSidebar" ';
        echo 'aria-labelledby="adminMobileSidebarLabel"><div class="offcanvas-header border-bottom">';
        echo '<h2 class="offcanvas-title h5" id="adminMobileSidebarLabel">miniPORTAL Admin</h2>';
        echo '<button class="btn-close btn-close-white" type="button" data-bs-dismiss="offcanvas" aria-label="Zamknij"></button>';
        echo '</div><div class="offcanvas-body p-0">';
        $this->renderAdminMenu($menuItems, $activePath, true);
        echo '</div></div>';
        $this->renderAdminMobileMenuButton();
        echo '<div class="admin-preview rounded-0 border-0"><div class="admin-shell">';
        echo '<aside class="admin-sidebar" aria-label="Nawigacja panelu"><div class="admin-sidebar-header">';
        $panelHome = in_array('/admin', array_column($menuItems, 'path'), true)
            ? '/admin' : (string) ($menuItems[0]['path'] ?? '/');
        echo '<a class="admin-brand text-decoration-none" href="' . $this->escape($panelHome) . '">';
        echo $this->brandLogo('admin-brand-logo', 'admin-logo.png') . '<span>miniPORTAL</span></a></div>';
        $this->renderAdminMenu($menuItems, $activePath);
        echo '</aside>';
        echo '<div class="admin-workspace"><header class="admin-topbar">';
        echo '<button class="admin-icon-button d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#adminMobileSidebar" aria-controls="adminMobileSidebar" aria-label="Otwórz nawigację panelu"><span class="admin-mobile-menu-icon" aria-hidden="true"></span></button>';
        echo '<div class="admin-search" data-admin-search><span class="admin-search-mark" aria-hidden="true">SZ</span>';
        echo '<label class="visually-hidden" for="admin-global-search">Szukaj w panelu</label>';
        echo '<input class="form-control" id="admin-global-search" type="search" placeholder="Szukaj w panelu..." ';
        echo 'autocomplete="off" aria-controls="admin-search-results" aria-expanded="false" data-admin-search-input>';
        echo '<div class="admin-search-results" id="admin-search-results" role="listbox" hidden data-admin-search-results>';
        foreach ($this->adminSearchItems as $item) {
            $terms = strtolower($item['label'] . ' ' . $item['description'] . ' ' . $item['section'] . ' ' . $item['keywords']);
            echo '<a class="admin-search-result" role="option" href="' . $this->escape($this->safeHref($item['href'])) . '" ';
            echo 'data-admin-search-item data-search="' . $this->escape($terms) . '" hidden>';
            echo '<strong>' . $this->escape($item['label']) . '</strong><span>';
            echo $this->escape($item['section'] . ' / ' . $item['description']) . '</span></a>';
        }
        echo '<p class="admin-search-empty" data-admin-search-empty hidden>Brak pasujących funkcji.</p></div></div>';
        echo '<div class="ms-auto d-flex align-items-center gap-2">';
        echo '<a class="admin-icon-button text-decoration-none" href="index.php" aria-label="Wróć do strony głównej">HM</a>';
        echo '<div class="dropdown admin-user-menu">';
        echo '<button class="admin-user-menu-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">';
        $this->renderAdminAvatar($user);
        echo '<span class="admin-user-copy d-none d-sm-block"><strong>' . $this->escape($user['name']) . '</strong>';
        echo '<span>' . $this->escape($this->adminRolePreview['label'] ?? $user['role']) . '</span></span></button>';
        echo '<div class="dropdown-menu dropdown-menu-end admin-user-dropdown">';
        foreach ($this->adminProfileLinks($user) as $link) {
            echo '<a class="dropdown-item" href="' . $this->escape($this->safeHref($link['href'])) . '">';
            echo $this->escape($link['label']) . '</a>';
        }
        if (($user['logout_action'] ?? '') !== '' && ($user['logout_token'] ?? '') !== '') {
            echo '<div class="dropdown-divider"></div><form action="' . $this->escape($user['logout_action']) . '" method="post">';
            $this->csrf_field($user['logout_token']);
            echo '<button class="dropdown-item" type="submit">Wyloguj</button></form>';
        }
        echo '</div></div>';
        echo '</div></header>';
        $this->renderAdminRolePreview();
        echo '<main id="admin-main" class="admin-content">';
    }

    public function end_admin_page(): void
    {
        echo '</main></div></div></div>';
        echo '<script src="/templates/shared/assets/vendor/bootstrap/5.3.8/bootstrap.bundle.min.js" ';
        echo 'integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>';
        echo '<script src="' . $this->asset('js/admin.js') . '"></script>';
        echo '<script src="' . $this->adminWorkspaceAsset('js/admin-workspace.js') . '"></script>';
        if (isset($this->requiredAssets['admin_catalog'])) {
            $catalogScript = dirname(__DIR__) . '/shared/assets/js/admin-catalog.js';
            echo '<script src="/templates/shared/assets/js/admin-catalog.js?v=';
            echo $this->escape(is_file($catalogScript) ? (string) filemtime($catalogScript) : '1') . '"></script>';
        }
        if (isset($this->requiredAssets['minecraft_console'])) {
            echo '<script src="/templates/shared/assets/vendor/js-yaml/4.1.0/js-yaml.min.js"></script>';
            echo '<script src="/templates/shared/assets/vendor/codemirror/5.65.20/codemirror.min.js"></script>';
            echo '<script src="/templates/shared/assets/vendor/codemirror/5.65.20/yaml.min.js"></script>';
            echo '<script src="/templates/shared/assets/vendor/codemirror/5.65.20/toml.js"></script>';
            $consoleFile = dirname(__DIR__) . '/shared/assets/js/minecraft-console.js';
            $consoleVersion = is_file($consoleFile) ? (string) filemtime($consoleFile) : '1';
            echo '<script src="/templates/shared/assets/js/minecraft-console.js?v='
                . $this->escape($consoleVersion) . '"></script>';
        }
        $tablesFile = dirname(__DIR__) . '/shared/assets/js/admin-tables.js';
        $tablesVersion = is_file($tablesFile) ? (string) filemtime($tablesFile) : '1';
        echo '<script src="/templates/shared/assets/js/admin-tables.js?v=' . $this->escape($tablesVersion) . '"></script>';
        $asyncFile = dirname(__DIR__) . '/shared/assets/js/admin-async-content.js';
        $asyncVersion = is_file($asyncFile) ? (string) filemtime($asyncFile) : '1';
        echo '<script src="/templates/shared/assets/js/admin-async-content.js?v=' . $this->escape($asyncVersion) . '"></script>';
        if (isset($this->requiredAssets['charts'])) {
            $chartsFile = dirname(__DIR__) . '/shared/assets/js/admin-charts.js';
            $chartsVersion = is_file($chartsFile) ? (string) filemtime($chartsFile) : '1';
            echo '<script src="/templates/shared/assets/js/admin-charts.js?v=' . $this->escape($chartsVersion) . '"></script>';
        }
        $this->render_schedule_notice();
        echo '</body></html>';
    }

    public function render_admin_metric(string $label, string $value, string $symbol, string $detail = '', string $tone = ''): void
    {
        echo '<article class="metric-card" data-symbol="' . $this->escape(substr($symbol, 0, 3)) . '">';
        echo '<span class="metric-label">' . $this->escape($label) . '</span>';
        $tone = $this->adminStatusTone($tone);
        $class = $tone === '' ? '' : ' text-' . $tone . '-emphasis';
        echo '<strong class="metric-value' . $class . '">' . $this->escape($value) . '</strong>';
        if ($detail !== '') {
            echo '<span class="metric-change">' . $this->escape($detail) . '</span>';
        }
        echo '</article>';
    }

    public function render_admin_action_table(array $headers, array $rows, string $csrfToken, ?array $bulkAction = null): void
    {
        static $bulkTableSequence = 0;
        $bulkFormId = '';
        $bulkField = 'ids[]';
        if ($bulkAction !== null && ($bulkAction['action'] ?? '') !== '') {
            $bulkFormId = 'admin-bulk-' . substr(hash('sha256', (string) $bulkAction['action'] . (string) ($bulkAction['label'] ?? '')), 0, 12) . '-' . (++$bulkTableSequence);
            $bulkField = preg_match('/^[A-Za-z0-9_-]+\[\]$/', (string) ($bulkAction['field'] ?? 'ids[]')) === 1 ? (string) ($bulkAction['field'] ?? 'ids[]') : 'ids[]';
            echo '<form class="admin-bulk-action" id="' . $this->escape($bulkFormId) . '" action="' . $this->escape((string) $bulkAction['action']) . '" method="post"' . (($bulkAction['confirm'] ?? '') !== '' ? ' data-confirm="' . $this->escape((string) $bulkAction['confirm']) . '"' : '') . '>';
            $this->csrf_field($csrfToken);
            if (isset($bulkAction['choice'])) {
                $choice = $bulkAction['choice'];
                echo '<label for="' . $this->escape($bulkFormId . '-choice') . '">' . $this->escape((string) $choice['label']) . '</label>';
                echo '<select class="form-select form-select-sm w-auto mw-100" id="' . $this->escape($bulkFormId . '-choice') . '" name="' . $this->escape((string) $choice['name']) . '">';
                foreach ($choice['options'] as $value => $label) {
                    echo '<option value="' . $this->escape((string) $value) . '">' . $this->escape((string) $label) . '</option>';
                }
                echo '</select>';
            }

            echo '<button class="btn btn-sm btn-danger" type="submit" data-admin-bulk-submit disabled>' . $this->escape((string) ($bulkAction['label'] ?? 'Wykonaj dla zaznaczonych')) . '</button><span data-admin-bulk-count aria-live="polite">Nie zaznaczono pozycji</span></form>';
        }
        echo '<div class="table-responsive"><table class="table admin-table align-middle mb-0">';
        echo '<thead><tr>';
        if ($bulkFormId !== '') { echo '<th scope="col" class="admin-bulk-select"><input class="form-check-input" type="checkbox" data-admin-bulk-all aria-label="Zaznacz wszystkie pozycje na tej stronie"></th>'; }
        foreach ($headers as $header) {
            if (is_array($header)) {
                $direction = in_array(($header['direction'] ?? ''), ['asc', 'desc'], true) ? $header['direction'] : '';
                $reset = (bool) ($header['reset'] ?? false);
                echo '<th scope="col"><a class="admin-table-sort' . ($direction !== '' ? ' is-active' : '') . '" href="'
                    . $this->escape((string) $header['href']) . '">' . $this->escape((string) $header['label'])
                    . '<span aria-hidden="true">' . ($reset ? '↺' : ($direction === 'asc' ? '↑' : ($direction === 'desc' ? '↓' : '↕'))) . '</span></a></th>';
            } else {
                echo '<th scope="col">' . $this->escape((string) $header) . '</th>';
            }
        }
        echo '<th scope="col" class="text-end">Akcje</th></tr></thead><tbody>';

        foreach ($rows as $row) {
            echo '<tr>';
            if ($bulkFormId !== '') { echo '<td class="admin-bulk-select"><input class="form-check-input" type="checkbox" name="' . $this->escape($bulkField) . '" value="' . $this->escape((string) ($row['selection_value'] ?? '')) . '" form="' . $this->escape($bulkFormId) . '" data-admin-bulk-item aria-label="Zaznacz pozycję"></td>'; }
            foreach ($row['cells'] as $index => $cell) {
                echo '<td>' . $this->adminStatusText((string) $cell, (string) ($row['cell_tones'][$index] ?? '')) . '</td>';
            }
            echo '<td class="text-end"><div class="admin-table-actions">';

            foreach ($row['actions'] as $action) {
                $variant = $this->buttonVariant($action['variant'] ?? 'outline-light');
                $label = $this->escape($action['label']);

                if (($action['modal'] ?? '') !== '') {
                    $modalId = preg_replace('/[^A-Za-z0-9_-]/', '', (string) $action['modal']);
                    echo '<button class="btn btn-sm btn-' . $variant . '" type="button" data-bs-toggle="modal" data-bs-target="#' . $this->escape($modalId) . '">' . $label . '</button>';
                    continue;
                }

                if (isset($action['href'])) {
                    echo '<a class="btn btn-sm btn-' . $variant . '" href="';
                    echo $this->escape($action['href']) . '">' . $label . '</a>';
                    continue;
                }

                if (!isset($action['action'])) {
                    continue;
                }

                echo '<form class="admin-table-action-form" action="' . $this->escape($action['action']) . '" method="post"';
                if (($action['confirm'] ?? '') !== '') {
                    echo ' data-confirm="' . $this->escape((string) $action['confirm']) . '"';
                }
                echo '>';
                $this->csrf_field($csrfToken);
                foreach ($action['fields'] ?? [] as $name => $value) {
                    echo '<input type="hidden" name="' . $this->escape((string) $name) . '" value="';
                    echo $this->escape((string) $value) . '">';
                }
                echo '<button class="btn btn-sm btn-' . $variant . '" type="submit">' . $label . '</button></form>';
            }

            echo '</div></td></tr>';
        }

        echo '</tbody></table></div>';
    }

    private function errorSummary(int $status): string
    {
        return match ($status) {
            401 => 'This part of the site requires sign-in.',
            403 => 'Your account cannot access this view.',
            500 => 'Wait a moment and try again.',
            404 => 'This address does not point to an active page.',
            405 => 'This address exists, but expects a different request method.',
            default => 'The request could not be handled correctly.',
        };
    }

    private function renderBrandHead(string $title, string $description, bool $indexable = true): void
    {
        $loadingStyles = dirname(__DIR__) . '/shared/assets/css/page-loading.css';
        $loadingScript = dirname(__DIR__) . '/shared/assets/js/page-loading.js';
        echo '<link rel="stylesheet" href="/templates/shared/assets/css/page-loading.css?v=';
        echo $this->escape(is_file($loadingStyles) ? (string) filemtime($loadingStyles) : '1') . '">';
        echo '<script defer src="/templates/shared/assets/js/page-loading.js?v=';
        echo $this->escape(is_file($loadingScript) ? (string) filemtime($loadingScript) : '1') . '"></script>';
        echo '<meta name="color-scheme" content="dark">';
        echo '<meta name="theme-color" content="' . $this->escape($this->publicThemeColor) . '">';
        echo '<meta name="application-name" content="' . $this->escape($this->publicName) . '">';
        echo '<meta name="mobile-web-app-capable" content="yes">';
        echo '<meta name="apple-mobile-web-app-capable" content="yes">';
        echo '<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">';
        echo '<meta name="apple-mobile-web-app-title" content="' . $this->escape($this->publicName) . '">';
        echo '<link rel="icon" href="' . $this->faviconAsset('favicon.ico') . '" sizes="16x16 32x32 48x48 64x64 128x128 256x256">';
        echo '<link rel="icon" type="image/png" sizes="256x256" href="' . $this->faviconAsset('favicon-256x256.png') . '">';
        echo '<link rel="icon" type="image/png" sizes="96x96" href="' . $this->faviconAsset('favicon-96x96.png') . '">';
        echo '<link rel="icon" type="image/png" sizes="48x48" href="' . $this->faviconAsset('favicon-48x48.png') . '">';
        echo '<link rel="icon" type="image/png" sizes="32x32" href="' . $this->faviconAsset('favicon-32x32.png') . '">';
        echo '<link rel="icon" type="image/png" sizes="16x16" href="' . $this->faviconAsset('favicon-16x16.png') . '">';
        echo '<link rel="apple-touch-icon" sizes="180x180" href="' . $this->faviconAsset('apple-touch-icon.png') . '">';
        echo '<link rel="manifest" href="' . $this->faviconAsset('site.webmanifest') . '">';
        if (!$indexable) {
            echo '<meta name="robots" content="' . ($this->articlePageMetadata === [] ? 'noindex, nofollow' : 'noindex, follow') . '">';
            return;
        }

        echo '<meta name="robots" content="' . $this->escape($this->publicMetaRobots) . '">';
        if ($this->publicMetaAuthor !== '') {
            echo '<meta name="author" content="' . $this->escape($this->publicMetaAuthor) . '">';
        }
        if ($this->publicGoogleSiteVerification !== '') {
            echo '<meta name="google-site-verification" content="';
            echo $this->escape($this->publicGoogleSiteVerification) . '">';
        }
        if ($this->publicBingSiteVerification !== '') {
            echo '<meta name="msvalidate.01" content="' . $this->escape($this->publicBingSiteVerification) . '">';
        }

        $canonicalUrl = $this->publicCanonicalUrl();
        if ($canonicalUrl !== '') {
            echo '<link rel="canonical" href="' . $this->escape($canonicalUrl) . '">';
        }
        $logoPath = (string) parse_url($this->flightAsset('logo.png'), PHP_URL_PATH);
        $logoUrl = $this->absolutePublicUrl($logoPath);
        $socialImageUrl = $this->publicSocialImageUrl !== ''
            ? $this->absolutePublicUrl($this->publicSocialImageUrl)
            : $logoUrl;
        $this->renderPublicSocialType();
        echo '<meta property="og:site_name" content="' . $this->escape($this->publicName) . '">';
        echo '<meta property="og:title" content="' . $this->escape($title) . '">';
        echo '<meta property="og:description" content="' . $this->escape($description) . '">';
        if ($canonicalUrl !== '') {
            echo '<meta property="og:url" content="' . $this->escape($canonicalUrl) . '">';
        }
        echo '<meta property="og:image" content="' . $this->escape($socialImageUrl) . '">';
        if ($this->publicSocialImageAlt !== '') {
            echo '<meta property="og:image:alt" content="' . $this->escape($this->publicSocialImageAlt) . '">';
        }
        if ($this->publicSocialImageUrl === '') {
            echo '<meta property="og:image:type" content="image/png">';
            echo '<meta property="og:image:width" content="512"><meta property="og:image:height" content="512">';
        }
        echo '<meta name="twitter:card" content="';
        echo $this->publicSocialImageUrl !== '' ? 'summary_large_image' : 'summary';
        echo '"><meta name="twitter:title" content="' . $this->escape($title) . '">';
        echo '<meta name="twitter:description" content="' . $this->escape($description) . '">';
        echo '<meta name="twitter:image" content="' . $this->escape($socialImageUrl) . '">';
        if ($this->publicSocialImageAlt !== '') {
            echo '<meta name="twitter:image:alt" content="' . $this->escape($this->publicSocialImageAlt) . '">';
        }
        if ($this->publicTwitterSite !== '') {
            echo '<meta name="twitter:site" content="@' . $this->escape($this->publicTwitterSite) . '">';
        }

        if ($this->publicUrl !== '') {
            $structuredData = json_encode([
                '@context' => 'https://schema.org',
                '@graph' => [
                    [
                        '@type' => 'Organization',
                        '@id' => $this->publicUrl . '/#organization',
                        'name' => $this->publicName,
                        'url' => $this->publicUrl . '/',
                        'logo' => [
                            '@type' => 'ImageObject',
                            'url' => $logoUrl,
                            'width' => 512,
                            'height' => 512,
                        ],
                    ],
                    [
                        '@type' => 'WebSite',
                        '@id' => $this->publicUrl . '/#website',
                        'url' => $this->publicUrl . '/',
                        'name' => $this->publicName,
                        'inLanguage' => $this->publicLanguage,
                        'publisher' => ['@id' => $this->publicUrl . '/#organization'],
                    ],
                ],
            ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);
            echo '<script type="application/ld+json">' . $structuredData . '</script>';
        }
        $this->renderAdSenseScript($indexable);
    }

}
