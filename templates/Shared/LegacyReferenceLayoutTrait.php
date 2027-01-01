<?php

declare(strict_types=1);

namespace SyntaxDevTeam\Cms\Templates\Shared;

/** Emergency legacy rendering when the portable layout engine cannot initialize. */
trait LegacyReferenceLayoutTrait
{
    private function legacyStartPage(string $title, string $description = '', bool $indexable = true): void
    {
        $this->currentPageIndexable = $indexable;
        $pageTitle = $title;
        $metaDescription = $description !== '' ? $description : $this->publicMetaDescription;

        echo '<!doctype html><html lang="' . $this->escape($this->publicPageLanguage()) . '" data-bs-theme="dark"><head>';
        echo '<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
        echo '<meta name="description" content="' . $this->escape($metaDescription) . '">';
        if ($this->publicMetaKeywords !== '') {
            echo '<meta name="keywords" content="' . $this->escape($this->publicMetaKeywords) . '">';
        }
        echo '<title>' . $this->escape($pageTitle) . '</title>';
        $this->renderBrandHead($pageTitle, $metaDescription, $indexable);
        echo '<link href="/templates/shared/assets/vendor/bootstrap/5.3.8/bootstrap.min.css" rel="stylesheet" ';
        echo 'integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">';
        echo '<link rel="stylesheet" href="' . $this->asset('css/stylebook.css') . '">';
        echo '<link rel="stylesheet" href="' . $this->asset('css/homepage.css') . '">';
        $this->renderPrivacyStyles();
        if ($this->publicStandalone) {
            $version = filemtime(dirname(__DIR__) . '/shared/assets/css/storefront.css');
            echo '<link rel="stylesheet" href="/templates/shared/assets/css/storefront.css?v=' . $version . '">';
        }
        echo '</head><body' . ($this->publicStandalone ? ' data-storefront="' . $this->storefrontColorScheme . '"' : '') . '><a class="visually-hidden-focusable skip-link" href="#content">Skip to content</a>';
        $this->renderPublicNavbar($this->publicNavigation, $this->publicAuthenticated);
        echo '<main id="content" tabindex="-1">';
    }

    private function legacyEndPage(): void
    {
        echo '</main>';
        $this->renderPublicFooter($this->publicNavigation);
        $this->renderPrivacyNotice($this->publicNavigation);
        echo '<script src="/templates/shared/assets/vendor/bootstrap/5.3.8/bootstrap.bundle.min.js" ';
        echo 'integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>';
        echo '<script src="' . $this->asset('js/site.js') . '"></script>';
        if (isset($this->requiredAssets['charts'])) {
            $chartsFile = dirname(__DIR__) . '/shared/assets/js/admin-charts.js';
            $chartsVersion = is_file($chartsFile) ? (string) filemtime($chartsFile) : '1';
            echo '<script src="/templates/shared/assets/js/admin-charts.js?v=' . $this->escape($chartsVersion) . '"></script>';
        }
        $this->renderFastStatsScript($this->currentPageIndexable);
        $this->render_schedule_notice();
        echo '</body></html>';
    }

    private function legacyStartAdminPage(string $title, array $menuItems, string $activePath, array $user): void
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
        echo '</head><body class="admin-stylebook admin-workspace-v2"><div class="site-grid" aria-hidden="true"></div>';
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

    private function legacyEndAdminPage(): void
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

    private function legacyAdminIdentities(
        array $user,
        array $providers,
        string $unlinkAction,
        string $csrfToken,
        string $message = '',
        string $variant = 'info',
    ): void {
        echo '<!doctype html><html lang="pl" data-bs-theme="dark"><head>';
        echo '<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
        $this->renderBrandHead('', '', false);
        echo '<title>Połączone konta - miniPORTAL Admin</title>';
        echo '<link href="/templates/shared/assets/vendor/bootstrap/5.3.8/bootstrap.min.css" rel="stylesheet">';
        echo '<link rel="stylesheet" href="' . $this->asset('css/stylebook.css') . '">';
        echo '<link rel="stylesheet" href="' . $this->asset('css/admin.css') . '">';
        echo '</head><body class="admin-stylebook">';
        $this->renderAdminRolePreview();
        echo '<main class="container py-5">';
        echo '<a class="admin-brand text-decoration-none mb-4" href="index.php?route=/admin">';
        echo $this->brandLogo('admin-brand-logo', 'admin-logo.png') . '<span>miniPORTAL Admin</span></a>';
        echo '<section class="admin-panel mt-4"><div class="admin-panel-header">';
        echo '<div><p class="showcase-label mb-1">Profil</p><h1 class="h3 mb-1">Połączone tożsamości</h1>';
        echo '<p class="text-secondary mb-0">' . $this->escape($user['name']) . ' · ' . $this->escape($user['role']) . '</p></div>';
        echo '<a class="btn btn-outline-light" href="index.php?route=/admin/profile">Wróć do profilu</a></div>';

        if ($message !== '') {
            $allowedVariants = ['success', 'danger', 'warning', 'info'];
            $variant = in_array($variant, $allowedVariants, true) ? $variant : 'info';
            echo '<div class="alert alert-' . $variant . ' mx-4 mt-4" role="alert">' . $this->escape($message) . '</div>';
        }

        echo '<div class="table-responsive"><table class="table admin-table align-middle mb-0">';
        echo '<thead><tr><th>Dostawca</th><th>Status</th><th class="text-end">Akcja</th></tr></thead><tbody>';
        foreach ($providers as $provider) {
            echo '<tr><td><strong>' . $this->escape($provider['label']) . '</strong></td><td>';
            echo $provider['linked']
                ? '<span class="badge text-bg-success">Połączono</span>'
                : ($provider['configured']
                    ? '<span class="badge text-bg-secondary">Dostępny</span>'
                    : '<span class="badge text-bg-dark">Nieskonfigurowany</span>');
            echo '</td><td class="text-end">';

            if ($provider['linked']) {
                echo '<form class="d-inline" action="' . $this->escape($unlinkAction) . '" method="post">';
                $this->csrf_field($csrfToken);
                echo '<input type="hidden" name="provider" value="' . $this->escape($provider['name']) . '">';
                echo '<button class="btn btn-sm btn-outline-danger" type="submit">Odłącz</button></form>';
            } elseif ($provider['configured']) {
                echo '<a class="btn btn-sm btn-primary" href="index.php?route=/admin/identity/';
                echo $this->escape(rawurlencode($provider['name'])) . '/link">Połącz</a>';
            } else {
                echo '<span class="text-secondary">Brak konfiguracji</span>';
            }
            echo '</td></tr>';
        }
        echo '</tbody></table></div></section></main>';
        $tablesFile = dirname(__DIR__) . '/shared/assets/js/admin-tables.js';
        $tablesVersion = is_file($tablesFile) ? (string) filemtime($tablesFile) : '1';
        echo '<script src="/templates/shared/assets/js/admin-tables.js?v=' . $this->escape($tablesVersion) . '"></script>';
        $this->render_schedule_notice();
        echo '</body></html>';
    }

    private function legacyRenderHomepage(array $sections, array $pages, bool $authenticated): void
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
        echo '</head><body>';
        echo '<div class="site-grid" aria-hidden="true"></div><a class="visually-hidden-focusable skip-link" href="#content">Skip to content</a>';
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

        echo '</main>';
        $this->renderPublicFooter($pages);
        $this->renderPrivacyNotice($pages);
        echo '<script src="/templates/shared/assets/vendor/bootstrap/5.3.8/bootstrap.bundle.min.js" ';
        echo 'integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>';
        echo '<script src="' . $this->asset('js/site.js') . '"></script>';
        $this->renderFastStatsScript(true);
        $this->render_schedule_notice();
        echo '</body></html>';
    }

    private function legacyAdminLogin(
        string $action,
        array $identities,
        string $csrfToken,
        string $message = '',
        string $variant = 'info',
    ): void {
        echo '<!doctype html><html lang="pl" data-bs-theme="dark"><head>';
        echo '<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
        echo '<meta name="description" content="Logowanie do panelu miniPORTAL">';
        $this->renderBrandHead('', '', false);
        echo '<title>Logowanie - miniPORTAL Admin</title>';
        echo '<link href="/templates/shared/assets/vendor/bootstrap/5.3.8/bootstrap.min.css" rel="stylesheet" ';
        echo 'integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">';
        echo '<link rel="stylesheet" href="' . $this->asset('css/stylebook.css') . '">';
        echo '<link rel="stylesheet" href="' . $this->asset('css/admin.css') . '">';
        echo '</head><body class="admin-stylebook"><div class="site-grid" aria-hidden="true"></div>';
        echo '<main class="min-vh-100 d-grid align-items-center py-4"><div class="container">';
        echo '<div class="login-stage border-0 bg-transparent shadow-none"><section class="login-panel">';
        echo '<a class="admin-brand text-decoration-none" href="index.php">';
        echo $this->brandLogo('admin-brand-logo', 'admin-logo.png') . '<span>miniPORTAL Admin</span></a>';
        echo '<p class="showcase-label mt-5 mb-2">Bezpieczny dostęp</p>';
        echo '<h1 class="h2 fw-bold">Zaloguj się do panelu</h1>';
        echo '<p class="text-secondary">Konto i uprawnienia pozostają lokalne, niezależnie od wybranego dostawcy tożsamości.</p>';

        if ($message !== '') {
            $allowedVariants = ['success', 'danger', 'warning', 'info'];
            $variant = in_array($variant, $allowedVariants, true) ? $variant : 'info';
            echo '<div class="alert alert-' . $variant . '" role="alert">' . $this->escape($message) . '</div>';
        }

        echo '<div class="form-check my-3"><input class="form-check-input" type="checkbox" id="remember-login" name="remember" value="1" form="provider-login">';
        echo '<label class="form-check-label" for="remember-login">Zapamiętaj mnie na tym urządzeniu przez 30 dni</label></div>';
        echo '<p class="small text-secondary">Zaznacz tylko na swoim urządzeniu. Wylogowanie usuwa zapamiętane logowanie.</p>';
        echo '<form id="provider-login" method="post" action="' . $this->escape($action) . '">';
        $this->csrf_field($csrfToken);
        echo '</form><div class="provider-list">';
        foreach ($identities as $identity) {
            $provider = strtolower((string) $identity['provider']);
            $providerIcon = $this->providerIcon($provider);
            $providerIconClass = 'provider-icon provider-icon-' . $this->providerIconClass($provider);

            if (($identity['href'] ?? '') !== '') {
                echo '<button type="submit" form="provider-login" class="provider-button text-decoration-none w-100" formaction="' . $this->escape($identity['href']) . '">';
                echo '<span class="' . $providerIconClass . '" aria-hidden="true">' . $providerIcon . '</span>';
                echo '<span><strong class="d-block">' . $this->escape($identity['label']) . '</strong>';
                echo '<small class="text-secondary">' . $this->escape($identity['description']) . '</small></span>';
                echo '<span class="provider-arrow" aria-hidden="true">-&gt;</span></button>';
                continue;
            }

            echo '<form action="' . $this->escape($action) . '" method="post">';
            $this->csrf_field($csrfToken);
            echo '<input type="hidden" name="provider" value="' . $this->escape($identity['provider']) . '">';
            echo '<input type="hidden" name="subject" value="' . $this->escape($identity['subject']) . '">';
            echo '<button class="provider-button" type="submit"><span class="' . $providerIconClass . '" aria-hidden="true">';
            echo $providerIcon . '</span>';
            echo '<span><strong class="d-block">' . $this->escape($identity['label']) . '</strong>';
            echo '<small class="text-secondary">' . $this->escape($identity['description']) . '</small></span>';
            echo '<span class="provider-arrow" aria-hidden="true">-&gt;</span></button></form>';
        }
        if ($identities === []) {
            echo '<div class="state-card py-4"><span class="state-icon" aria-hidden="true">OFF</span>';
            echo '<h2 class="h5">Brak aktywnych dostawców</h2>';
            echo '<p class="text-secondary mb-0">Skonfiguruj adapter OAuth albo świadomie włącz tryb demonstracyjny.</p></div>';
        }
        $this->render_schedule_notice();
        echo '</div></section></div></div></main></body></html>';
    }

    private function legacyAdminAccessState(
        int $status,
        string $title,
        string $message,
        string $actionHref,
        string $actionLabel,
    ): void {
        echo '<!doctype html><html lang="pl" data-bs-theme="dark"><head>';
        echo '<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
        $this->renderBrandHead('', '', false);
        echo '<title>' . $this->escape((string) $status) . ' - miniPORTAL Admin</title>';
        echo '<link href="/templates/shared/assets/vendor/bootstrap/5.3.8/bootstrap.min.css" rel="stylesheet">';
        echo '<link rel="stylesheet" href="' . $this->asset('css/stylebook.css') . '">';
        echo '<link rel="stylesheet" href="' . $this->asset('css/admin.css') . '">';
        echo '</head><body class="admin-stylebook">';
        $this->renderAdminRolePreview();
        echo '<main class="container min-vh-100 d-grid align-items-center py-5">';
        echo '<section class="state-card access-state-card">';
        echo '<span class="state-code">' . $this->escape((string) $status) . '</span>';
        echo '<h1 class="h3">' . $this->escape($title) . '</h1>';
        echo '<p class="text-secondary">' . $this->escape($message) . '</p>';
        echo '<a class="btn btn-primary" href="' . $this->escape($actionHref) . '">' . $this->escape($actionLabel) . '</a>';
        $this->render_schedule_notice();
        echo '</section></main></body></html>';
    }
}
