<?php

declare(strict_types=1);

namespace SyntaxDevTeam\Cms\Core;

use SyntaxDevTeam\Cms\Database\CrudApp;
use Throwable;

final class Bootstrap
{
    private ?CrudApp $database = null;

    private string $databaseStatus = 'Nie skonfigurowano';

    private TemplateCacheInterface $templateCache;

    private ComponentRenderer $components;

    private function __construct(
        private array $config,
        private readonly ThemeInterface $theme,
        private readonly Request $request,
        private readonly Security $security,
        private readonly array $availableThemes,
    ) {
    }

    public static function boot(array $config): self
    {
        $timezone = (string) ($config['app']['timezone'] ?? 'UTC');
        date_default_timezone_set($timezone);

        $appConfig = is_array($config['app'] ?? null) ? $config['app'] : [];
        $trustedProxies = is_array($appConfig['trusted_proxies'] ?? null) ? $appConfig['trusted_proxies'] : [];
        $request = Request::fromGlobals(
            (int) ($appConfig['request_max_body_bytes'] ?? 1048576),
            $trustedProxies
        );
        $security = new Security($config['session'] ?? []);
        $security->boot($request);
        $edgeCacheConfig = is_array($config['edge_cache'] ?? null) ? $config['edge_cache'] : [];
        (new EdgeCachePolicy(
            ($edgeCacheConfig['anonymous_html_enabled'] ?? false) === true,
            (string) (($config['session'] ?? [])['name'] ?? 'MINIPORTALSESSID'),
            (int) ($edgeCacheConfig['edge_ttl'] ?? 60),
            (int) ($edgeCacheConfig['stale_while_revalidate'] ?? 300),
            (int) ($edgeCacheConfig['stale_if_error'] ?? 86400),
        ))->register($request);

        $themeEngine = new ThemeEngine(dirname(__DIR__) . '/templates');
        $availableThemes = $themeEngine->available();
        $configuredTheme = (string) ($config['app']['theme'] ?? 'default');
        [$database, $databaseStatus] = self::connectDatabase($config);
        $config['app'] = array_replace(
            $config['app'] ?? [],
            self::themeSettings($database)
        );
        $config['app']['public_path'] = $request->path();
        if (AdSenseSettings::client($config['app']) !== '') {
            $security->allowAds($request->path());
        }
        $requestContext = ThemeContext::forRequest($request);
        $context = ThemeContext::forPresentation($request);
        $legacy = (string) ($config['app']['theme'] ?? $configuredTheme);
        $legacy = isset($availableThemes[$legacy]) ? $legacy : (isset($availableThemes[$configuredTheme]) ? $configuredTheme : 'default');
        foreach (ThemeContext::cases() as $candidate) {
            $key = $candidate->settingKey();
            $choice = (string) ($config['app'][$key] ?? '');
            $config['app'][$key] = isset($availableThemes[$choice]) ? $choice : $legacy;
        }
        $selection = $themeEngine->loadContext($context, $config['app'], $configuredTheme);
        $config['app']['theme'] = $selection->name; // legacy consumers use current context's resolved theme
        $config['app']['theme_context'] = $context->value;
        $application = new self(
            $config,
            $selection->theme,
            $request,
            $security,
            $availableThemes,
        );
        $application->components = new SyntaxThemeComponentRenderer($selection->name, $selection->context);
        $application->database = $database;
        $application->databaseStatus = $databaseStatus;
        $cacheConfig = is_array($config['cache'] ?? null) ? $config['cache'] : [];
        $application->templateCache = new ContextTemplateCache(
            new FileTemplateCache(
                dirname(__DIR__) . '/cache/templates',
                ($cacheConfig['enabled'] ?? true) === true,
                (int) ($cacheConfig['ttl'] ?? 300),
            ),
            $requestContext,
            $selection->name,
            hash('sha256', dirname(__DIR__) . "\0" . (string) ($config['app']['version'] ?? '') . "\0" . (string) filemtime(__FILE__)),
        );

        return $application;
    }

    public function theme(): ThemeInterface
    {
        return $this->theme;
    }

    public function components(): ComponentRenderer
    {
        return $this->components;
    }

    public function database(): ?CrudApp
    {
        return $this->database;
    }

    public function request(): Request
    {
        return $this->request;
    }

    public function security(): Security
    {
        return $this->security;
    }

    public function templateCache(): TemplateCacheInterface
    {
        return $this->templateCache;
    }

    public function config(): array
    {
        return $this->config;
    }

    /**
     * @return array<string, string>
     */
    public function availableThemes(): array
    {
        return $this->availableThemes;
    }

    public function diagnostics(): array
    {
        return [
            ['Konfiguracja', 'config/config.php', 'Gotowa'],
            ['Warstwa CRUD', CrudApp::class, $this->databaseStatus],
            ['Autoloader', Autoloader::class, 'Gotowy'],
            ['Silnik startowy', self::class, 'Gotowy'],
            ['ThemeEngine', ThemeEngine::class, 'Gotowy'],
            ['Cache szablonów', FileTemplateCache::class, 'Skonfigurowany'],
            ['Security', Security::class, 'Gotowy'],
            ['Request', Request::class, 'Gotowy'],
            ['Router', Router::class, 'Gotowy'],
            ['ModuleInterface', ModuleInterface::class, 'Gotowy'],
            ['Menu panelu', AdminMenuRegistry::class, 'Gotowy'],
            ['Szablon', $this->theme::class, 'Gotowy'],
            ['Stylebook', 'templates/default/stylebook.html', 'Gotowy'],
        ];
    }

    /**
     * @return array{0: ?CrudApp, 1: string}
     */
    private static function connectDatabase(array $config): array
    {
        $databaseConfig = $config['database'] ?? [];

        if (($databaseConfig['enabled'] ?? false) !== true) {
            return [null, 'Nie skonfigurowano'];
        }

        unset($databaseConfig['enabled']);

        try {
            return [CrudApp::getInstance($databaseConfig), 'Połączono przez CrudApp'];
        } catch (Throwable $exception) {
            $status = ($config['app']['debug'] ?? false)
                ? 'Błąd: ' . $exception->getMessage()
                : 'Błąd połączenia';

            return [null, $status];
        }
    }

    /**
     * @return array<string, string>
     */
    private static function themeSettings(?CrudApp $database): array
    {
        if ($database === null) {
            return [];
        }

        try {
            $rows = $database->read(
                'system_settings',
                ['setting_key', 'setting_value'],
                ['setting_key' => [
                    'theme',
                    'public_theme',
                    'admin_theme',
                    'public_url',
                    'public_name',
                    'public_default_title',
                    'public_eyebrow',
                    'public_meta_description',
                    'public_meta_keywords',
                    'public_meta_author',
                    'public_meta_robots',
                    'public_locale',
                    'public_social_image_url',
                    'public_social_image_alt',
                    'public_twitter_site',
                    'public_theme_color',
                    'public_google_site_verification',
                    'public_bing_site_verification',
                    'public_footer_text',
                    'public_footer_credit',
                    'public_footer_credit_visible',
                    'public_footer_links_enabled',
                    'public_footer_links',
                    'public_maintenance_enabled',
                    'public_maintenance_title',
                    'public_maintenance_message',
                    'public_favicon_path',
                    'public_favicon_version',
                    'public_faststats_enabled',
                    'public_faststats_site_key',
                    'public_faststats_cookieless',
                    'public_faststats_web_vitals',
                    'public_faststats_error_tracking',
                    'public_faststats_session_replays',
                    'public_faststats_debug',
                    AdSenseSettings::KEY,
                    AdSenseSettings::WAIT_KEY,
                ]]
            ) ?? [];
        } catch (Throwable) {
            return [];
        }

        $settings = [];
        foreach ($rows as $row) {
            $key = (string) ($row['setting_key'] ?? '');
            if (in_array($key, [
                'theme',
                'public_theme',
                'admin_theme',
                'public_url',
                'public_name',
                'public_default_title',
                'public_eyebrow',
                'public_meta_description',
                'public_meta_keywords',
                'public_meta_author',
                'public_meta_robots',
                'public_locale',
                'public_social_image_url',
                'public_social_image_alt',
                'public_twitter_site',
                'public_theme_color',
                'public_google_site_verification',
                'public_bing_site_verification',
                'public_footer_text',
                'public_footer_credit',
                'public_footer_credit_visible',
                'public_footer_links_enabled',
                'public_footer_links',
                'public_maintenance_enabled',
                'public_maintenance_title',
                'public_maintenance_message',
                'public_favicon_path',
                'public_favicon_version',
                'public_faststats_enabled',
                'public_faststats_site_key',
                'public_faststats_cookieless',
                'public_faststats_web_vitals',
                'public_faststats_error_tracking',
                'public_faststats_session_replays',
                'public_faststats_debug',
                AdSenseSettings::KEY,
                AdSenseSettings::WAIT_KEY,
            ], true)) {
                $settings[$key] = (string) ($row['setting_value'] ?? '');
            }
        }

        return $settings;
    }
}
