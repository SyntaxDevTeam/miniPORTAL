<?php

declare(strict_types=1);

namespace SyntaxDevTeam\Cms\Modules\System;

use RuntimeException;
use SyntaxDevTeam\Cms\Core\AdSenseSettings;
use SyntaxDevTeam\Cms\Database\DataAccess;

final class SystemSettingsRepository
{
    public function __construct(
        private readonly DataAccess $database,
    ) {
    }

    /**
     * @param array<string, string> $defaults
     * @return array<string, string>
     */
    public function themeSettings(array $defaults): array
    {
        $rows = $this->database->read(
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
            ]]
        ) ?? [];
        foreach ($rows as $row) {
            $defaults[(string) $row['setting_key']] = (string) $row['setting_value'];
        }

        return $defaults;
    }

    /**
     * @param array<string, string> $settings
     * @param array<string, string> $availableThemes
     */
    public function saveThemeSettings(array $settings, array $availableThemes, int $actorId): void
    {
        $this->saveThemeChoice((string) ($settings['theme'] ?? ''), $availableThemes, $actorId);
        $this->saveBrandingSeoSettings($settings, $actorId);
    }

    /**
     * @param array<string, string> $availableThemes
     */
    public function saveThemeChoice(string $theme, array $availableThemes, int $actorId): void
    {
        $theme = trim($theme);
        if (!isset($availableThemes[$theme])) {
            throw new RuntimeException('Wybrany motyw nie istnieje.');
        }

        // Preserve the old API: an explicit legacy single-theme choice sets both.
        $this->saveThemeChoices($theme, $theme, $availableThemes, $actorId);
    }

    /** Validate both selections before the atomic write. The legacy key remains public-compatible. */
    public function saveThemeChoices(string $publicTheme, string $adminTheme, array $availableThemes, int $actorId): void
    {
        $publicTheme = trim($publicTheme);
        $adminTheme = trim($adminTheme);
        if (!isset($availableThemes[$publicTheme], $availableThemes[$adminTheme])) {
            throw new RuntimeException('Wybrany motyw publiczny lub administracyjny nie istnieje.');
        }
        $this->database->transaction(function () use ($publicTheme, $adminTheme, $actorId): bool {
            $this->upsertSettings(['theme' => $publicTheme, 'public_theme' => $publicTheme, 'admin_theme' => $adminTheme], $actorId);
            return true;
        });
    }

    /**
     * @param array<string, string> $settings
     */
    public function saveBrandingSeoSettings(array $settings, int $actorId): void
    {
        $this->saveBrandingSettings($settings, $actorId);
        $this->saveSeoSettings($settings, $actorId);
    }

    /** @param array<string, string> $settings */
    public function saveBrandingSettings(array $settings, int $actorId): void
    {
        $publicName = trim((string) ($settings['public_name'] ?? ''));
        $publicEyebrow = trim((string) ($settings['public_eyebrow'] ?? ''));
        $themeColor = strtolower(trim((string) ($settings['public_theme_color'] ?? '')));
        $footerText = trim((string) ($settings['public_footer_text'] ?? ''));
        if ($publicName === '' || strlen($publicName) > 80) {
            throw new RuntimeException('Nazwa publiczna jest wymagana i może mieć maksymalnie 80 znaków.');
        }
        if ($publicEyebrow === '' || strlen($publicEyebrow) > 160) {
            throw new RuntimeException('Nadtytuł jest wymagany i może mieć maksymalnie 160 znaków.');
        }
        if (preg_match('/^#[0-9a-f]{6}$/', $themeColor) !== 1) {
            throw new RuntimeException('Kolor motywu musi mieć format HEX, np. #080c12.');
        }
        if (array_key_exists('public_footer_text', $settings) && ($footerText === '' || strlen($footerText) > 160)) {
            throw new RuntimeException('Tekst stopki jest wymagany i może mieć maksymalnie 160 znaków.');
        }

        $this->upsertSettings([
            'public_name' => $publicName,
            'public_eyebrow' => $publicEyebrow,
            'public_theme_color' => $themeColor,
            ...(array_key_exists('public_footer_text', $settings) ? ['public_footer_text' => $footerText] : []),
        ], $actorId);
    }

    /** @param array<string, string> $settings */
    public function saveFooterSettings(array $settings, int $actorId): void
    {
        $values = \SyntaxDevTeam\Cms\Core\PublicFooterSettings::validate($settings);
        $pdo = $this->database->pdo();
        $pdo->beginTransaction();
        try {
            $this->upsertSettings($values, $actorId);
            $pdo->commit();
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
    }

    public function saveFaviconSettings(string $path, string $version, int $actorId): void
    {
        if (preg_match('#^/[A-Za-z0-9/_-]+$#', $path) !== 1 || !ctype_digit($version)) {
            throw new RuntimeException('Nieprawidłowa konfiguracja ikon strony.');
        }

        $this->upsertSettings([
            'public_favicon_path' => rtrim($path, '/'),
            'public_favicon_version' => $version,
        ], $actorId);
    }

    /** @param array<string, string> $settings */
    public function saveMaintenanceSettings(array $settings, int $actorId): void
    {
        $enabled = $this->settingEnabled($settings, 'public_maintenance_enabled');
        $title = trim((string) ($settings['public_maintenance_title'] ?? ''));
        $message = trim((string) ($settings['public_maintenance_message'] ?? ''));

        if ($title === '' || strlen($title) > 120) {
            throw new RuntimeException('Tytuł strony w budowie jest wymagany i może mieć maksymalnie 120 znaków.');
        }
        if ($message === '' || strlen($message) > 500) {
            throw new RuntimeException('Komunikat strony w budowie jest wymagany i może mieć maksymalnie 500 znaków.');
        }

        $this->upsertSettings([
            'public_maintenance_enabled' => $enabled ? '1' : '0',
            'public_maintenance_title' => $title,
            'public_maintenance_message' => $message,
        ], $actorId);
    }

    /** @param array<string, string> $settings */
    public function saveFastStatsSettings(array $settings, int $actorId): void
    {
        $siteKey = trim((string) ($settings['public_faststats_site_key'] ?? ''));
        $enabled = $this->settingEnabled($settings, 'public_faststats_enabled');
        if ($siteKey !== '' && preg_match('/^[A-Za-z0-9._:-]{8,160}$/', $siteKey) !== 1) {
            throw new RuntimeException('FastStats Site Key ma nieprawidłowy format.');
        }
        if ($enabled && $siteKey === '') {
            throw new RuntimeException('Włączona integracja FastStats wymaga Site Key.');
        }

        $this->upsertSettings([
            'public_faststats_enabled' => $enabled ? '1' : '0',
            'public_faststats_site_key' => $siteKey,
            'public_faststats_cookieless' => $this->settingEnabled($settings, 'public_faststats_cookieless') ? '1' : '0',
            'public_faststats_web_vitals' => $this->settingEnabled($settings, 'public_faststats_web_vitals') ? '1' : '0',
            'public_faststats_error_tracking' => $this->settingEnabled($settings, 'public_faststats_error_tracking') ? '1' : '0',
            'public_faststats_session_replays' => $this->settingEnabled($settings, 'public_faststats_session_replays') ? '1' : '0',
            'public_faststats_debug' => $this->settingEnabled($settings, 'public_faststats_debug') ? '1' : '0',
        ], $actorId);
    }

    public function saveAdSenseClient(string $value, bool $waitForConsent, int $actorId): void
    {
        $client = AdSenseSettings::normalize($value);
        if (trim($value) !== '' && $client === '') {
            throw new RuntimeException('Identyfikator AdSense ma postać ca-pub- i samych cyfr.');
        }

        $this->upsertSettings([AdSenseSettings::KEY => $client, AdSenseSettings::WAIT_KEY => $waitForConsent ? '1' : '0'], $actorId);
    }

    /** @param array<string, string> $settings */
    public function saveSeoSettings(array $settings, int $actorId): void
    {
        $publicUrl = rtrim(trim((string) ($settings['public_url'] ?? '')), '/');
        $defaultTitle = trim((string) ($settings['public_default_title'] ?? ''));
        $metaDescription = trim((string) ($settings['public_meta_description'] ?? ''));
        $metaKeywords = trim((string) ($settings['public_meta_keywords'] ?? ''));
        $metaAuthor = trim((string) ($settings['public_meta_author'] ?? ''));
        $metaRobots = trim((string) ($settings['public_meta_robots'] ?? ''));
        $locale = trim((string) ($settings['public_locale'] ?? ''));
        $socialImageUrl = trim((string) ($settings['public_social_image_url'] ?? ''));
        $socialImageAlt = trim((string) ($settings['public_social_image_alt'] ?? ''));
        $twitterSite = ltrim(trim((string) ($settings['public_twitter_site'] ?? '')), '@');
        $googleVerification = trim((string) ($settings['public_google_site_verification'] ?? ''));
        $bingVerification = trim((string) ($settings['public_bing_site_verification'] ?? ''));

        if (filter_var($publicUrl, FILTER_VALIDATE_URL) === false || !str_starts_with($publicUrl, 'https://')
            || parse_url($publicUrl, PHP_URL_QUERY) !== null || parse_url($publicUrl, PHP_URL_FRAGMENT) !== null
            || !in_array((string) parse_url($publicUrl, PHP_URL_PATH), ['', '/'], true)
            || strlen($publicUrl) > 255) {
            throw new RuntimeException('Bazowy adres strony musi być poprawnym adresem HTTPS bez zapytania i fragmentu.');
        }
        if ($defaultTitle === '' || strlen($defaultTitle) > 120) {
            throw new RuntimeException('Domyślny tytuł jest wymagany i może mieć maksymalnie 120 znaków.');
        }
        if ($metaDescription === '' || strlen($metaDescription) > 320) {
            throw new RuntimeException('Opis meta jest wymagany i może mieć maksymalnie 320 znaków.');
        }
        if (strlen($metaKeywords) > 255 || strlen($metaAuthor) > 80) {
            throw new RuntimeException('Słowa kluczowe lub autor przekraczają dozwolony limit.');
        }
        if (!in_array($metaRobots, [
            'index, follow',
            'index, follow, max-image-preview:large',
            'noindex, nofollow',
        ], true)) {
            throw new RuntimeException('Wybrano nieobsługiwaną politykę indeksowania.');
        }
        if (preg_match('/^[a-z]{2}_[A-Z]{2}$/', $locale) !== 1) {
            throw new RuntimeException('Locale musi mieć format język_KRAJ, np. pl_PL.');
        }
        if ($socialImageUrl !== '' && !$this->isSafePublicUrl($socialImageUrl)) {
            throw new RuntimeException('Obraz społecznościowy musi używać lokalnej ścieżki /... albo adresu HTTPS.');
        }
        if (strlen($socialImageUrl) > 500 || strlen($socialImageAlt) > 200) {
            throw new RuntimeException('Adres lub opis obrazu społecznościowego jest zbyt długi.');
        }
        if ($socialImageUrl !== '' && $socialImageAlt === '') {
            throw new RuntimeException('Niestandardowy obraz społecznościowy wymaga krótkiego opisu.');
        }
        if ($twitterSite !== '' && preg_match('/^[A-Za-z0-9_]{1,15}$/', $twitterSite) !== 1) {
            throw new RuntimeException('Nazwa konta X/Twitter ma nieprawidłowy format.');
        }
        foreach ([$googleVerification, $bingVerification] as $verification) {
            if (strlen($verification) > 255 || ($verification !== ''
                && preg_match('/^[A-Za-z0-9._=+-]+$/', $verification) !== 1)) {
                throw new RuntimeException('Token weryfikacyjny zawiera niedozwolone znaki.');
            }
        }

        $this->upsertSettings([
            'public_url' => $publicUrl,
            'public_default_title' => $defaultTitle,
            'public_meta_description' => $metaDescription,
            'public_meta_keywords' => $metaKeywords,
            'public_meta_author' => $metaAuthor,
            'public_meta_robots' => $metaRobots,
            'public_locale' => $locale,
            'public_social_image_url' => $socialImageUrl,
            'public_social_image_alt' => $socialImageAlt,
            'public_twitter_site' => $twitterSite,
            'public_google_site_verification' => $googleVerification,
            'public_bing_site_verification' => $bingVerification,
        ], $actorId);
    }

    private function isSafePublicUrl(string $url): bool
    {
        if (str_starts_with($url, '/') && !str_starts_with($url, '//')) {
            return !str_contains($url, "\0") && !str_contains($url, '\\');
        }

        return filter_var($url, FILTER_VALIDATE_URL) !== false && str_starts_with($url, 'https://');
    }

    /** @param array<string, string> $settings */
    private function settingEnabled(array $settings, string $key): bool
    {
        return filter_var($settings[$key] ?? '0', FILTER_VALIDATE_BOOL);
    }

    /**
     * @return array<string, string|array{label: string, main: bool, footer: bool, order?: int}>
     */
    public function publicNavigationSettings(): array
    {
        $row = $this->database->read(
            'system_settings',
            ['setting_value'],
            ['setting_key' => 'public_navigation']
        )[0] ?? null;
        $decoded = is_array($row)
            ? json_decode((string) ($row['setting_value'] ?? '{}'), true)
            : [];
        if (!is_array($decoded)) {
            return [];
        }

        $settings = [];
        foreach ($decoded as $id => $value) {
            if (!is_string($id)) {
                continue;
            }
            if (is_string($value) && in_array($value, ['none', 'main', 'footer'], true)) {
                $settings[$id] = $value;
                continue;
            }
            if (!is_array($value)) {
                continue;
            }

            $label = trim((string) ($value['label'] ?? ''));
            $setting = [
                'label' => strlen($label) <= 80 ? $label : '',
                'main' => (bool) ($value['main'] ?? false),
                'footer' => (bool) ($value['footer'] ?? false),
            ];
            if (isset($value['order'])) {
                $setting['order'] = max(0, min(65535, (int) $value['order']));
            }
            $settings[$id] = $setting;
        }

        return $settings;
    }

    /**
     * @return array<string, string>
     */
    public function publicNavigationAreas(): array
    {
        $areas = [];
        foreach ($this->publicNavigationSettings() as $id => $setting) {
            if (is_string($setting)) {
                $areas[$id] = $setting;
                continue;
            }
            $areas[$id] = $setting['main'] ? 'main' : ($setting['footer'] ? 'footer' : 'none');
        }

        return $areas;
    }

    /** @return array<string, bool> */
    public function dashboardWidgetSettings(): array
    {
        $row = $this->database->read(
            'system_settings',
            ['setting_value'],
            ['setting_key' => 'dashboard_widgets']
        )[0] ?? null;
        $decoded = is_array($row) ? json_decode((string) ($row['setting_value'] ?? '{}'), true) : [];
        if (!is_array($decoded)) {
            return [];
        }
        $settings = [];
        foreach ($decoded as $id => $enabled) {
            if (is_string($id) && preg_match('/^[a-z][a-z0-9_.-]{1,95}$/', $id) === 1) {
                $settings[$id] = (bool) $enabled;
            }
        }
        return $settings;
    }

    /** @return array<string, array{section:string,order:?int}> */
    public function adminMenuLayout(): array
    {
        $layout = [];
        foreach ($this->workspaceSetting('admin_menu_layout') as $path => $item) {
            if (is_string($path) && is_array($item)) {
                $layout[$path] = [
                    'section' => is_string($item['section'] ?? null) ? $item['section'] : '',
                    'order' => is_int($item['order'] ?? null) ? $item['order'] : null,
                ];
            }
        }

        return $layout;
    }

    public function saveAdminMenuLayout(array $layout, int $actorId): void
    {
        $this->saveWorkspaceSetting('admin_menu_layout', $layout, $actorId);
    }

    public function personalDashboard(int $userId): array
    {
        $preferences = $this->workspaceSetting('admin_dashboard.' . $userId);

        return [
            'visibility' => array_filter(
                (array) ($preferences['visibility'] ?? []),
                static fn ($value): bool => is_bool($value)
            ),
            'order' => array_filter(
                (array) ($preferences['order'] ?? []),
                static fn ($value): bool => is_int($value)
            ),
            'shortcuts' => array_values(array_filter(
                (array) ($preferences['shortcuts'] ?? []),
                'is_string'
            )),
        ];
    }

    public function savePersonalDashboard(array $preferences, int $actorId): void
    {
        $this->saveWorkspaceSetting('admin_dashboard.' . $actorId, $preferences, $actorId);
    }

    private function workspaceSetting(string $key): array
    {
        $row = $this->database->read('system_settings', ['setting_value'], ['setting_key' => $key])[0] ?? [];
        $value = json_decode((string) ($row['setting_value'] ?? ''), true);

        return is_array($value) ? $value : [];
    }

    private function saveWorkspaceSetting(string $key, array $value, int $actorId): void
    {
        $this->upsertSettings([
            $key => json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
        ], $actorId);
    }

    /** @param array<string, bool> $settings */
    public function saveDashboardWidgetSettings(array $settings, int $actorId): void
    {
        $clean = [];
        foreach ($settings as $id => $enabled) {
            if (is_string($id) && preg_match('/^[a-z][a-z0-9_.-]{1,95}$/D', $id) === 1) {
                $clean[$id] = (bool) $enabled;
            }
        }
        if ($clean === []) {
            return;
        }

        // The merge happens under the unique key lock, including the first write from two tabs.
        $statement = $this->database->pdo()->prepare(
            "INSERT INTO system_settings (setting_key, setting_value, updated_by) VALUES ('dashboard_widgets', :patch, :actor) "
            . "ON DUPLICATE KEY UPDATE setting_value = "
            . "JSON_MERGE_PATCH(IF(JSON_VALID(setting_value), setting_value, '{}'), VALUES(setting_value)), "
            . "updated_by = VALUES(updated_by), updated_at = CURRENT_TIMESTAMP"
        );
        $statement->execute([
            ':patch' => json_encode($clean, JSON_THROW_ON_ERROR),
            ':actor' => $actorId,
        ]);
    }

    /**
     * @param array<string, array{label: string, main: bool, footer: bool, order: int}> $settings
     * @param array<string, string> $allowedLinks
     */
    public function savePublicNavigationSettings(array $settings, array $allowedLinks, int $actorId): void
    {
        $clean = [];
        foreach ($settings as $id => $setting) {
            if (!isset($allowedLinks[$id])) {
                continue;
            }
            $label = trim((string) ($setting['label'] ?? ''));
            if ($label === '') {
                $label = $allowedLinks[$id];
            }
            if (strlen($label) > 80) {
                throw new RuntimeException('Etykieta linku publicznego może mieć maksymalnie 80 znaków.');
            }

            $clean[$id] = [
                'label' => $label,
                'main' => (bool) ($setting['main'] ?? false),
                'footer' => (bool) ($setting['footer'] ?? false),
                'order' => max(0, min(65535, (int) ($setting['order'] ?? 100))),
            ];
        }

        $this->upsertSettings([
            'public_navigation' => json_encode($clean, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
        ], $actorId);
    }

    /** @param list<string> $ids */
    public function reorderPublicNavigation(
        array $ids,
        \SyntaxDevTeam\Cms\Core\PublicNavigationRegistry $registry,
        int $actorId
    ): void {
        $expected = array_column($registry->items(), 'id');
        if (count($ids) !== count($expected) || count($ids) > 65536
            || array_filter($ids, static fn ($id): bool => !is_string($id)) !== []
            || count(array_unique($ids)) !== count($ids)
            || array_diff($expected, $ids) !== []) {
            throw new \InvalidArgumentException('Nieprawidłowe linki nawigacji.');
        }
        $pdo = $this->database->pdo();
        $pdo->beginTransaction();
        try {
            $statement = $pdo->query(
                "SELECT setting_value FROM system_settings WHERE setting_key = 'public_navigation' FOR UPDATE"
            );
            $row = $statement->fetch(\PDO::FETCH_ASSOC);
            $decoded = json_decode((string) ($row['setting_value'] ?? '{}'), true);
            $settings = is_array($decoded) ? $decoded : [];
            $positions = array_flip($ids);
            foreach ($registry->items($settings) as $item) {
                $settings[$item['id']] = [
                    'label' => $item['label'],
                    'main' => $item['show_main'],
                    'footer' => $item['show_footer'],
                    'order' => $positions[$item['id']],
                ];
            }
            $this->upsertSettings([
                'public_navigation' => json_encode($settings, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            ], $actorId);
            $pdo->commit();
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
    }

    /**
     * Atomic partial update: preserve other links even when changes arrive from multiple tabs.
     *
     * @param array<string, array{label: string, order: int}> $allowedLinks
     * @return array{label: string, main: bool, footer: bool, order: int}
     */
    public function updatePublicNavigationField(
        string $id,
        string $field,
        string $value,
        array $allowedLinks,
        int $actorId
    ): array {
        if (!isset($allowedLinks[$id]) || !in_array($field, ['main', 'footer', 'label', 'order'], true)) {
            throw new RuntimeException('Nieprawidłowy link lub pole nawigacji.');
        }
        if (in_array($field, ['main', 'footer'], true) && !in_array($value, ['0', '1'], true)) {
            throw new RuntimeException('Nieprawidłowy stan przełącznika.');
        }
        if ($field === 'order' && (preg_match('/^(?:0|[1-9][0-9]{0,4})$/D', $value) !== 1 || (int) $value > 65535)) {
            throw new RuntimeException('Nieprawidłowa kolejność.');
        }
        if ($field === 'label' && strlen(trim($value)) > 80) {
            throw new RuntimeException('Zbyt długa etykieta linku.');
        }

        $pdo = $this->database->pdo();
        $pdo->beginTransaction();
        try {
            $statement = $pdo->query(
                "SELECT setting_value FROM system_settings WHERE setting_key = 'public_navigation' FOR UPDATE"
            );
            $row = $statement->fetch(\PDO::FETCH_ASSOC);
            $decoded = json_decode((string) ($row['setting_value'] ?? '{}'), true);
            $settings = is_array($decoded) ? $decoded : [];
            $saved = $settings[$id] ?? null;
            $defaultArea = is_string($saved) ? $saved
                : (is_array($saved) ? (string) ($saved['area'] ?? 'none') : 'none');
            $defaultMain = $defaultArea === 'main';
            $defaultFooter = $defaultArea === 'footer';
            $savedMain = is_array($saved) ? (bool) ($saved['main'] ?? false) : $defaultMain;
            $savedFooter = is_array($saved) ? (bool) ($saved['footer'] ?? false) : $defaultFooter;
            if (!$savedMain && !$savedFooter) {
                $savedMain = $defaultMain;
                $savedFooter = $defaultFooter;
            }

            $entry = [
                'label' => is_array($saved) ? trim((string) ($saved['label'] ?? '')) : '',
                'main' => $savedMain,
                'footer' => $savedFooter,
                'order' => is_array($saved)
                    ? max(0, min(65535, (int) ($saved['order'] ?? $allowedLinks[$id]['order'])))
                    : $allowedLinks[$id]['order'],
            ];
            if ($entry['label'] === '' || strlen($entry['label']) > 80) {
                $entry['label'] = $allowedLinks[$id]['label'];
            }
            $entry[$field] = match ($field) {
                'main', 'footer' => $value === '1',
                'order' => (int) $value,
                'label' => trim($value) !== '' ? trim($value) : $allowedLinks[$id]['label'],
            };
            $settings[$id] = $entry;

            $this->upsertSettings([
                'public_navigation' => json_encode($settings, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            ], $actorId);
            $pdo->commit();
            return $entry;
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
    }

    /**
     * @param array<string, string> $values
     */
    private function upsertSettings(array $values, int $actorId): void
    {
        $pdo = $this->database->pdo();
        $statement = $pdo->prepare(
            'INSERT INTO system_settings (setting_key, setting_value, updated_by) '
            . 'VALUES (:setting_key, :setting_value, :updated_by) '
            . 'ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), '
            . 'updated_by = VALUES(updated_by), updated_at = CURRENT_TIMESTAMP'
        );
        foreach ($values as $key => $value) {
            $statement->execute([
                ':setting_key' => $key,
                ':setting_value' => $value,
                ':updated_by' => $actorId,
            ]);
        }
    }
}
