<?php

declare(strict_types=1);

namespace SyntaxDevTeam\Cms\Modules\System;

use SyntaxDevTeam\Cms\Core\AdminMenuRegistry;
use SyntaxDevTeam\Cms\Core\AdminWorkspaceThemeInterface;
use SyntaxDevTeam\Cms\Core\DashboardRegistry;
use SyntaxDevTeam\Cms\Core\Request;

trait AdminWorkspaceTrait
{
    private ?array $dashboardModuleEntries = null;

    private function defineWorkspaceMenuGroups(AdminMenuRegistry $menu): void
    {
        $menu->defineSection('Projekty i wydania', 35);
        $menu->defineSection('Serwery testowe', 42);
        $menu->defineSection('Rekrutacja i egzaminy', 44);
        $menu->defineSection('Boty i integracje', 46);
        $menu->setDefaultGroups([
            '/admin/projects' => 'Projekty i wydania',
            '/admin/builds' => 'Projekty i wydania',
            '/admin/licenses' => 'Projekty i wydania',
            '/admin/distribution-access' => 'Projekty i wydania',
            '/admin/plugin-stats' => 'Projekty i wydania',
            '/admin/minecraft-console' => 'Serwery testowe',
            '/minecraft/auth' => 'Serwery testowe',
            '/admin/login-core' => 'Serwery testowe',
            '/admin/server-provisioner' => 'Serwery testowe',
            '/admin/plugin-manager' => 'Serwery testowe',
            '/admin/server-resources' => 'Serwery testowe',
            '/admin/minecraft-monitor' => 'Serwery testowe',
            '/admin/node-manager' => 'Serwery testowe',
            '/admin/recruitment' => 'Rekrutacja i egzaminy',
            '/admin/exams' => 'Rekrutacja i egzaminy',
            '/admin/staff-exams' => 'Rekrutacja i egzaminy',
            '/admin/server-staff' => 'Rekrutacja i egzaminy',
            '/admin/econizer' => 'Boty i integracje',
            '/admin/econizer-bot-studio' => 'Boty i integracje',
            '/admin/syntaxdev-bot' => 'Boty i integracje',
            '/admin/discord' => 'Boty i integracje',
        ]);
    }

    public function registerDashboard(DashboardRegistry $dashboard): void
    {
        $dashboard->addMetric('system.active_modules', 'Aktywne moduły', 'Stan zainstalowanych modułów.', 'MOD', function (): array {
            $entries = $this->dashboardModules();
            $active = count(array_filter($entries, static fn (array $entry): bool => $entry['state']?->isActive() === true));
            $invalid = count(array_filter($entries, static fn (array $entry): bool => $entry['error'] !== null));

            return ['value' => $active, 'detail' => count($entries) . ' wykrytych · ' . $invalid . ' z błędem'];
        }, 'modules.view', 10);
        $dashboard->addMetric('system.pending_migrations', 'Oczekujące migracje', 'Migracje modułów.', 'SQL', fn (): array => [
            'value' => array_sum(array_map(static fn (array $entry): int => count($entry['pending']), $this->dashboardModules())),
            'detail' => 'Migracje modułów',
        ], 'modules.view', 20);
        $dashboard->addMetric('system.installed_extensions', 'Rozszerzenia', 'Stan zainstalowanych rozszerzeń.', 'EXT', function (): array {
            $entries = $this->dashboardModules();
            $installed = count(array_filter($entries, static fn (array $entry): bool => $entry['manifest']?->type === 'extension'
                && $entry['state']?->isInstalled() === true));
            $disabled = count(array_filter($entries, static fn (array $entry): bool => $entry['state']?->status === 'disabled'));

            return ['value' => $installed, 'detail' => $disabled . ' wyłączonych modułów'];
        }, 'modules.view', 30);
        $dashboard->addMetric('system.events_today', 'Zdarzenia dzisiaj', 'Dzisiejsze wpisy w dzienniku zdarzeń.', 'LOG', function (): array {
            $today = date('Y-m-d');
            $filters = ['date_from' => $today, 'date_to' => $today];

            return [
                'value' => $this->logs?->count($filters) ?? 0,
                'detail' => ($this->logs?->count($filters + ['result' => 'failed']) ?? 0) . ' nieudanych',
            ];
        }, 'logs.view', 40);
        $publishes = $this->platformReleasePublisher->available();
        $dashboard->addPanel('system.platform_updates',
            $publishes ? 'Publikacja miniPORTAL' : 'Aktualizacje miniPORTAL',
            $publishes ? 'Stan kodu macierzystego względem ostatniego opublikowanego wydania.'
                : 'Wydania platformy dostępne dla tej instalacji.', function () use ($publishes): array {
            if ($publishes) {
                return $this->platformPublicationPanel();
            }
            $current = (string) ($this->config['app']['version'] ?? '0.0.0');
            $release = $this->platformReleases->latestFor($current);

            return [
                'headers' => ['Zainstalowana wersja', 'Dostępna wersja'],
                'rows' => $release === null ? [] : [[$current, (string) $release['version']]],
                'empty' => 'Brak nowszego wydania.',
                'action' => ['label' => 'Otwórz aktualizacje', 'href' => 'index.php?route=/admin/system-updates'],
            ];
        }, 'settings.manage', 10);
        $dashboard->addPanel('system.module_updates',
            $publishes ? 'Publikacja modułów' : 'Aktualizacje modułów',
            $publishes ? 'Nowe lub zmienione pakiety względem centralnego katalogu.'
                : 'Dostępne aktualizacje z ostatniego odczytu katalogu.', function () use ($publishes): array {
            if ($publishes) {
                return $this->modulePublicationPanel();
            }
            $updates = $this->availableRemoteModuleUpdates($this->dashboardModules());

            return [
                'headers' => ['Dostępne aktualizacje'],
                'rows' => $updates === [] ? [] : [[count($updates)]],
                'empty' => 'Brak dostępnych aktualizacji modułów.',
                'action' => ['label' => 'Otwórz moduły', 'href' => 'index.php?route=/admin/modules'],
            ];
        }, 'modules.view', 20);
        $jobs = new ServerJobStatus(dirname(__DIR__, 2) . '/cache/server-jobs');
        if ($jobs->available()) {
            $dashboard->addPanel('system.server_jobs', 'Zadania serwera', 'Kopie, porządki i inne zadania uruchamiane przez serwer.',
                static fn (): array => $jobs->panel(time()), 'settings.manage', 5);
        }
        if ($jobs->hasBackups()) {
            $dashboard->addPanel('system.backups', 'Kopie zapasowe', 'Kopie baz i ustawień oraz ostatnia próba odtworzenia. '
                . 'Przywracanie wykonuje się na serwerze: deploy/server-jobs/README.md.',
                static fn (): array => $jobs->backupPanel(time()), 'settings.manage', 6);
        }
        $dashboard->addPanel('system.recent_activity', 'Ostatnia aktywność', 'Ostatnie wpisy z dziennika zdarzeń.', function (): array {
            $recent = $this->logs?->page(1, 10) ?? [];

            return [
                'meta' => count($recent) . ' zdarzeń',
                'action' => ['label' => 'Otwórz dziennik', 'href' => 'index.php?route=/admin/logs'],
                'headers' => ['Czas', 'Użytkownik', 'Zdarzenie', 'Wynik', 'Źródło'],
                'rows' => array_map(static fn (array $event): array => [
                    (string) ($event['created_at'] ?? ''),
                    (string) ($event['display_name'] ?? 'System'),
                    (string) ($event['event_type'] ?? ''),
                    (string) ($event['result'] ?? ''),
                    (string) ($event['provider'] ?? ''),
                ], $recent),
            ];
        }, 'logs.view', 30);
    }

    private function platformPublicationPanel(): array
    {
        $current = (string) ($this->config['app']['version'] ?? '0.0.0');
        $published = $this->platformReleasePublisher->latestPublishedVersion();
        if ($published === null) {
            $status = 'Pierwsze wydanie do publikacji';
        } elseif (version_compare($current, $published, '>')) {
            $status = 'Wersja lokalna czeka na publikację';
        } elseif (version_compare($current, $published, '<')) {
            $status = 'Lokalna wersja jest starsza od wydanej';
        } else {
            $status = match ($this->platformReleasePublisher->hasRuntimeChangesSinceRelease($published)) {
                true => 'Zmiany od wydania · podnieś wersję do publikacji',
                false => 'Pliki zgodne z tagiem wydania',
                null => 'Brak porównania z tagiem wydania',
            };
        }

        return [
            'meta' => $this->platformReleasePublisher->permissionIssues() === [] ? '' : 'Wydawca wymaga praw zapisu',
            'headers' => ['Kod lokalny', 'Ostatnie wydanie', 'Stan'],
            'rows' => [[$current, $published ?? 'Brak', $status]],
            'action' => ['label' => 'Otwórz wydania', 'href' => 'index.php?route=/admin/system-updates'],
        ];
    }

    private function modulePublicationPanel(): array
    {
        $queue = $this->moduleUpdateRefreshQueue->status();
        $queueLabel = match ($queue['status']) {
            'queued' => 'Przebudowa w kolejce',
            'running' => 'Trwa przebudowa katalogu',
            'failed' => 'Ostatnia przebudowa zakończona błędem',
            'completed' => 'Ostatnia przebudowa zakończona',
            default => 'Brak przebudów w historii kolejki',
        };
        if (!$this->moduleUpdatePublisher->available()) {
            $queueLabel .= ' · brak konfiguracji podpisywania';
        }
        try {
            $pending = $this->moduleUpdatePublisher->pendingPublications();
        } catch (\RuntimeException) {
            $pending = null;
        }
        $statusLabels = [
            'new' => 'Pierwsza publikacja',
            'new_version' => 'Nowa wersja do publikacji',
            'changed' => 'Zmiany plików w tej samej wersji',
            'older' => 'Kod starszy od opublikowanego',
            'missing_archive' => 'Brak opublikowanego archiwum',
            'unverified' => 'Nie można zweryfikować plików',
        ];

        return [
            'meta' => $queueLabel,
            'headers' => ['Moduł', 'Kod lokalny', 'Opublikowano', 'Stan'],
            'rows' => array_map(static fn (array $item): array => [
                $item['name'], $item['local'], $item['published'] ?? 'Brak', $statusLabels[$item['status']],
            ], $pending ?? []),
            'empty' => $pending === null ? 'Nie można porównać źródeł z katalogiem paczek.'
                : 'Wersje i odciski źródeł odpowiadają opublikowanym paczkom.',
            'action' => ['label' => 'Otwórz katalog modułów', 'href' => 'index.php?route=/admin/modules'],
        ];
    }

    private function dashboardModules(): array
    {
        return $this->dashboardModuleEntries ??= $this->moduleManager?->modules() ?? [];
    }

    private function renderDashboardWidgetSettings(): void
    {
        $definitions = $this->dashboard->definitions($this->auth->user()?->permissions ?? []);
        if ($definitions === []) {
            return;
        }

        $defaults = $this->settings->dashboardWidgetSettings();
        $community = $defaults['system.community'] ?? false;
        $widgets = array_map(static fn (array $item): array => [
            ...$item,
            'enabled' => $defaults[$item['id']] ?? $item['default_enabled'],
        ], $definitions);
        $this->theme->start_admin_panel('Widżety dashboardu', count($widgets) . ' dostępnych');
        if (is_callable([$this->theme, 'render_admin_dashboard_widget_settings'])) {
            $this->theme->render_admin_dashboard_widget_settings($widgets, $community, $this->security->csrfToken());
        } else {
            $fields = [
                ['name' => 'settings_scope', 'label' => 'Zakres ustawień', 'type' => 'hidden', 'value' => 'dashboard'],
                ['name' => 'dashboard_community', 'label' => 'Dashboard społeczności', 'type' => 'checkbox', 'checked' => $community],
            ];
            foreach ($widgets as $widget) {
                $fields[] = [
                    'name' => 'dashboard_widget_' . $this->publicNavigationFieldKey($widget['id']),
                    'label' => $widget['label'],
                    'type' => 'checkbox',
                    'checked' => $widget['enabled'],
                    'help' => $widget['description'],
                ];
            }
            $this->theme->render_form('index.php?route=/admin/settings', $fields, 'Zapisz widżety', $this->security->csrfToken());
        }
        $this->theme->end_admin_panel();
    }

    private function updateDashboardWidget(Request $request): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: private, no-store');
        header('X-Content-Type-Options: nosniff');

        $actor = $this->auth->user();
        if ($actor === null || $this->settings === null) {
            $this->settingsJson(503, 'Ustawienia są chwilowo niedostępne.');
            return;
        }
        if (!$this->security->validateCsrfToken($request->postString('_token'))) {
            $this->recordSettingsAudit($request, 'invalid_csrf', $actor->id);
            $this->settingsJson(403, 'Sesja wygasła. Odśwież stronę.');
            return;
        }
        $id = $request->postString('widget_id');
        $allowed = array_column($this->dashboard->definitions($actor->permissions), 'id');
        if ($id !== 'system.community' && !in_array($id, $allowed, true)) {
            $this->settingsJson(404, 'Widżet jest niedostępny. Odśwież stronę.');
            return;
        }
        $value = $request->postString('enabled');
        if (!in_array($value, ['0', '1'], true)) {
            $this->settingsJson(422, 'Nieprawidłowy stan przełącznika.');
            return;
        }
        try {
            $enabled = $value === '1';
            $this->settings->saveDashboardWidgetSettings([$id => $enabled], $actor->id);
            $this->recordSettingsAudit($request, 'success', $actor->id);
            $this->settingsJson(200, 'Zapisano.', ['id' => $id, 'enabled' => $enabled]);
        } catch (\Throwable $exception) {
            error_log('Dashboard widget update failed: ' . $exception->getMessage());
            $this->recordSettingsAudit($request, 'failed', $actor->id);
            $this->settingsJson(500, 'Nie udało się zapisać widżetu. Spróbuj ponownie.');
        }
    }

    private function renderWorkspaceEditor(string $mode, string $error = '', bool $saved = false): void
    {
        $actor = $this->auth->user();
        if ($actor === null) {
            return;
        }

        $isMenu = $mode === 'menu';
        $this->startPage(
            $isMenu ? 'Układ menu' : 'Dostosuj Dashboard',
            $isMenu ? '/admin/navigation' : '/admin/dashboard/customize',
            $isMenu
                ? 'Przydziel pozycje do kategorii i ustaw ich kolejność. Układ obowiązuje w całej instalacji.'
                : 'Wybierz skróty, widoczne widżety i ich kolejność. Ustawienia są przypisane do Twojego konta.'
        );
        if ($error !== '') {
            $this->theme->render_alert($error, 'danger');
        } elseif ($saved) {
            $this->theme->render_alert('Zapisano układ menu.', 'success');
        }
        if ($this->settings === null || !$this->theme instanceof AdminWorkspaceThemeInterface
            || $this->auth->rolePreview() !== null) {
            $this->theme->render_alert('Edycja układu jest teraz niedostępna.', 'info');
            $this->endPage();
            return;
        }

        $permissions = $actor->permissions;
        $menu = $this->menu->visibleFor($permissions);
        $model = ['mode' => $mode, 'rows' => []];
        if ($isMenu) {
            $layout = $this->settings->adminMenuLayout();
            $model['categories'] = $this->menu->sectionNames($permissions);
            $defaults = array_column($this->menu->items(), null, 'path');
            foreach ($menu as $item) {
                if (!$this->canArrangeMenuItem($item, $permissions)) {
                    continue;
                }
                $default = $defaults[$item['path']];
                $model['rows'][] = [
                    ...$item,
                    'key' => hash('sha256', $item['path']),
                    'effective_section' => $item['section'],
                    'section' => $this->menu->defaultSection($default),
                    'order' => $default['order'],
                    'custom' => $layout[$item['path']] ?? [],
                ];
            }
        } else {
            $defaults = $this->settings->dashboardWidgetSettings();
            $personal = $this->settings->personalDashboard($actor->id);
            foreach ($this->dashboardDefinitions($permissions, $defaults) as $item) {
                $model['rows'][] = [
                    ...$item,
                    'key' => hash('sha256', $item['id']),
                    'visible' => $personal['visibility'][$item['id']] ?? null,
                    'default_visible' => $defaults[$item['id']] ?? $item['default_enabled'],
                    'custom_order' => $personal['order'][$item['id']] ?? null,
                ];
            }
            usort($model['rows'], static fn (array $left, array $right): int =>
                [$left['type'], $left['custom_order'] ?? $left['order'], $left['order'], $left['label']]
                <=> [$right['type'], $right['custom_order'] ?? $right['order'], $right['order'], $right['label']]);
            $model['shortcuts'] = array_map(
                static fn (array $item): array => [
                    ...$item,
                    'selected' => in_array($item['path'], $personal['shortcuts'], true),
                ],
                $this->dashboardShortcutItems($menu)
            );
        }
        $this->theme->render_admin_workspace_editor($model, $this->security->csrfToken());
        $this->endPage();
    }

    private function dashboardDefinitions(array $permissions, array $defaults): array
    {
        return array_values(array_filter(
            $this->dashboard->definitions($permissions),
            static fn (array $item): bool => !($defaults['system.community'] ?? false)
                || !str_starts_with($item['id'], 'system.')
        ));
    }

    private function dashboardShortcutItems(array $menu): array
    {
        return array_values(array_filter($menu, static fn (array $item): bool =>
            !in_array($item['path'], ['/admin', '/admin/dashboard/customize', '/admin/navigation'], true)));
    }

    private function canArrangeMenuItem(array $item, array $permissions): bool
    {
        return !in_array($item['path'], ['/admin', '/admin/navigation'], true)
            && (in_array('*', $permissions, true) || in_array($item['permission'], $permissions, true));
    }

    private function updateWorkspace(Request $request, string $mode): void
    {
        $actor = $this->auth->user();
        if ($actor === null || $this->auth->rolePreview() !== null
            || !$this->security->validateCsrfToken($request->postString('_token'))) {
            http_response_code(403);
            $this->renderWorkspaceEditor($mode, 'Sesja wygasła lub edycja układu jest niedostępna.');
            return;
        }
        if ($this->settings === null) {
            http_response_code(503);
            $this->renderWorkspaceEditor($mode);
            return;
        }
        try {
            if ($mode === 'menu') {
                $this->saveMenuLayout($request, $actor->permissions, $actor->id);
                $this->recordSettingsAudit($request, 'success', $actor->id);
            } else {
                $this->saveDashboardLayout($request, $actor->permissions, $actor->id);
            }
            $target = $mode === 'menu' ? '/admin/navigation&saved=1' : '/admin&saved=1';
            header('Location: index.php?route=' . $target, true, 303);
        } catch (\InvalidArgumentException $exception) {
            http_response_code(422);
            $this->renderWorkspaceEditor($mode, $exception->getMessage());
        } catch (\Throwable $exception) {
            error_log('Admin workspace update failed: ' . $exception->getMessage());
            http_response_code(503);
            $this->renderWorkspaceEditor($mode, 'Nie udało się zapisać ustawień. Spróbuj ponownie.');
        }
    }

    private function saveMenuLayout(Request $request, array $permissions, int $actorId): void
    {
        $layout = $this->settings->adminMenuLayout();
        $rows = $request->postArray('rows');
        $reset = $request->postBool('reset');
        foreach ($this->menu->items() as $item) {
            if (!$this->canArrangeMenuItem($item, $permissions)) {
                continue;
            }
            $path = $item['path'];
            $row = $rows[hash('sha256', $path)] ?? null;
            if ($reset) {
                unset($layout[$path]);
                continue;
            }
            if (!is_array($row)) {
                continue;
            }
            $section = is_string($row['section'] ?? null) ? trim($row['section']) : '';
            if ($section !== '' && preg_match('/^[^\p{C}]{1,64}$/uD', $section) !== 1) {
                throw new \InvalidArgumentException('Nazwa kategorii może mieć najwyżej 64 znaki.');
            }
            $order = $this->workspaceOrder($row['order'] ?? null);
            if ($section === '' && $order === null) {
                unset($layout[$path]);
            } else {
                $layout[$path] = ['section' => $section, 'order' => $order];
            }
        }
        $this->settings->saveAdminMenuLayout($layout, $actorId);
    }

    private function saveDashboardLayout(Request $request, array $permissions, int $actorId): void
    {
        $personal = $this->settings->personalDashboard($actorId);
        if ($request->postBool('reset')) {
            $this->settings->savePersonalDashboard([], $actorId);
            return;
        }
        $rows = $request->postArray('rows');
        foreach ($this->dashboardDefinitions($permissions, $this->settings->dashboardWidgetSettings()) as $item) {
            $id = $item['id'];
            $row = $rows[hash('sha256', $id)] ?? null;
            if (!is_array($row)) {
                continue;
            }
            $order = $this->workspaceOrder($row['order'] ?? null);
            $visibility = match ($row['visibility'] ?? null) {
                'show' => true,
                'hide' => false,
                default => null,
            };
            unset($personal['visibility'][$id], $personal['order'][$id]);
            if ($visibility !== null) {
                $personal['visibility'][$id] = $visibility;
            }
            if ($order !== null) {
                $personal['order'][$id] = $order;
            }
        }
        $available = array_column($this->dashboardShortcutItems($this->menu->visibleFor($permissions)), 'path');
        $personal['shortcuts'] = [
            ...array_diff($personal['shortcuts'], $available),
            ...array_intersect($available, $request->postStringList('shortcuts')),
        ];
        $this->settings->savePersonalDashboard($personal, $actorId);
    }

    private function workspaceOrder(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }
        $order = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 65535]]);
        if ($order === false) {
            throw new \InvalidArgumentException('Kolejność musi być liczbą całkowitą od 0 do 65535.');
        }

        return $order;
    }
}
