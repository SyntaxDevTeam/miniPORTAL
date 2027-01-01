<?php

declare(strict_types=1);

use SyntaxDevTeam\Cms\Modules\Articles\ArticleRepository;
use SyntaxDevTeam\Cms\Modules\Articles\ArticlesModule;
use SyntaxDevTeam\Cms\Modules\CoreAuth\CoreAuthModule;
use SyntaxDevTeam\Cms\Modules\CoreAuth\OAuthAttemptLimiter;
use SyntaxDevTeam\Cms\Modules\CoreAuth\OAuthStateStore;
use SyntaxDevTeam\Cms\Modules\CoreAuth\UserAdministrationRepository;
use SyntaxDevTeam\Cms\Modules\CoreAuth\AuthProviderConfigStore;
use SyntaxDevTeam\Cms\Modules\CorePages\CorePagesModule;
use SyntaxDevTeam\Cms\Modules\CorePages\HomepageSectionItemRepository;
use SyntaxDevTeam\Cms\Modules\CorePages\HomepageSectionRepository;
use SyntaxDevTeam\Cms\Modules\CorePages\PageRepository;
use SyntaxDevTeam\Cms\Modules\CoreAuth\RegistrationConfig;
use SyntaxDevTeam\Cms\Modules\System\SystemAdminModule;
use SyntaxDevTeam\Cms\Modules\System\SystemLogRepository;
use SyntaxDevTeam\Cms\Modules\System\SystemSettingsRepository;
use SyntaxDevTeam\Cms\Modules\Team\TeamModule;
use SyntaxDevTeam\Cms\Modules\Team\TeamRepository;
use SyntaxDevTeam\Cms\Modules\UserProfile\UserProfileModule;
use SyntaxDevTeam\Cms\Modules\Widgets\WidgetRepository;
use SyntaxDevTeam\Cms\Modules\Widgets\WidgetsModule;
use SyntaxDevTeam\Cms\Modules\CoreAuthPolicyExtension\AuthPolicySettingsRepository;
use SyntaxDevTeam\Cms\Modules\CoreAuthPolicyExtension\CoreAuthPolicyExtensionModule;
use SyntaxDevTeam\Cms\Modules\CoreAuthPolicyExtension\CoreAuthPolicyProvider;

// Optional API is resolved lazily after module registration, including external packages.
$optionalMediaAssets = static function (array $services): ?\SyntaxDevTeam\Cms\Core\MediaCatalogInterface {
    $registry = $services['capabilities'] ?? null;
    return $registry instanceof \SyntaxDevTeam\Cms\Core\CapabilityRegistry
        ? new \SyntaxDevTeam\Cms\Core\OptionalMediaCatalog($registry) : null;
};


return [
    'CoreAuth' => [
        'directory' => 'CoreAuth',
        'required' => true,
        'factory' => static fn (array $services): CoreAuthModule => new CoreAuthModule(
            $services['theme'],
            $services['security'],
            $services['auth'],
            $services['providers'],
            new OAuthStateStore(),
            new OAuthAttemptLimiter(
                (int) ($services['auth_config']['oauth_window_seconds'] ?? 600),
                (int) ($services['auth_config']['oauth_start_limit'] ?? 10),
                (int) ($services['auth_config']['oauth_callback_limit'] ?? 20),
                addresses: $services['rate_limiter']
            ),
            $services['audit'],
            $services['admin_menu'],
            $services['access'],
            $services['database'] !== null
                ? new UserAdministrationRepository($services['database'])
                : null,
            RegistrationConfig::fromArray($services['auth_config']),
            $services['auth_demo_enabled']
        ),
    ],
    'UserProfile' => [
        'directory' => 'UserProfile',
        'enabled' => static fn (array $services): bool => $services['database'] !== null,
        'factory' => static fn (array $services): UserProfileModule => new UserProfileModule(
            $services['theme'],
            $services['admin_menu'],
            $services['auth'],
            $services['access'],
            $services['security'],
            $services['audit']
        ),
    ],
    'CorePages' => [
        'directory' => 'CorePages',
        'required' => true,
        'enabled' => static fn (array $services): bool => $services['database'] !== null,
        'factory' => static fn (array $services): CorePagesModule => new CorePagesModule(
            $services['theme'],
            $services['admin_menu'],
            new PageRepository($services['database']),
            new HomepageSectionRepository($services['database']),
            new HomepageSectionItemRepository($services['database']),
            $services['auth'],
            $services['access'],
            $services['security'],
            $services['audit'],
            $services['template_cache'],
            $optionalMediaAssets($services),
            $services['hooks'] ?? null
        ),
    ],
    'FileLibrary' => [
        'directory' => 'FileLibrary',
        'enabled' => static fn (array $services): bool => $services['database'] !== null,
        'factory' => static fn (array $services): \SyntaxDevTeam\Cms\Modules\FileLibrary\FileLibraryModule =>
            (require dirname(__DIR__) . '/modules/FileLibrary/factory.php')($services),
    ],
    'Articles' => [
        'directory' => 'Articles',
        'enabled' => static fn (array $services): bool => $services['database'] !== null,
        'factory' => static fn (array $services): ArticlesModule => new ArticlesModule(
            $services['theme'],
            $services['admin_menu'],
            new ArticleRepository($services['database']),
            $services['auth'],
            $services['access'],
            $services['security'],
            $services['audit'],
            $services['template_cache'],
            $optionalMediaAssets($services),
            $services['hooks'] ?? null,
            (string) ($services['config']['app']['public_url'] ?? ''),
            $services['components'] ?? null,
        ),
    ],
    'Team' => [
        'directory' => 'Team',
        'enabled' => static fn (array $services): bool => $services['database'] !== null,
        'factory' => static fn (array $services): TeamModule => new TeamModule(
            $services['theme'],
            $services['admin_menu'],
            new TeamRepository($services['database']),
            $services['auth'],
            $services['access'],
            $services['security'],
            $services['audit']
        ),
    ],
    'Widgets' => [
        'directory' => 'Widgets',
        'enabled' => static fn (array $services): bool => $services['database'] !== null,
        'factory' => static fn (array $services): WidgetsModule => new WidgetsModule(
            $services['theme'],
            $services['admin_menu'],
            new WidgetRepository($services['database']),
            $services['auth'],
            $services['security'],
            $services['audit'],
            $services['template_cache'],
            $services['available_themes'],
            $services['hooks'],
        ),
    ],
    'System' => [
        'directory' => 'System',
        'required' => true,
        'factory' => static fn (array $services): SystemAdminModule => new SystemAdminModule(
            $services['theme'],
            $services['admin_menu'],
            $services['auth'],
            $services['access'],
            $services['security'],
            $services['audit'],
            $services['module_manager'],
            $services['module_archive_importer'],
            $services['database'] !== null ? new SystemSettingsRepository($services['database']) : null,
            $services['database'] !== null ? new SystemLogRepository($services['database']) : null,
            $services['config'],
            $services['diagnostics'],
            $services['available_themes'],
            $services['template_cache'],
            $services['trusted_module_publishers'],
            $services['public_navigation'],
            $services['dashboard'],
            $services['brand_icon_generator'],
            $services['platform_releases'],
            $services['platform_updater'],
            $services['core_migration_runner'],
            $services['platform_release_publisher'],
            $services['github_release_dispatcher'],
            $services['auth_provider_config_store'],
            $services['module_updates'],
            $services['module_update_publisher'],
            $services['module_update_refresh_queue'],
            $services['distribution_access_credentials'],
            $services['distribution_access_gateway'],
            $services['components'] ?? null,
        ),
    ],
    'CoreAuthPolicyExtension' => [
    'directory' => 'CoreAuthPolicyExtension',
    'enabled' => static fn (array $services): bool => $services['database'] !== null,
    'factory' => static function (array $services): CoreAuthPolicyExtensionModule {
        $userAdministration = new UserAdministrationRepository($services['database']);
        $settings = new AuthPolicySettingsRepository($services['database']);
        $policy = new CoreAuthPolicyProvider($settings, $userAdministration);
        $coreRegistrationMode = strtolower(trim((string) (
            $services['auth_config']['registration_mode'] ?? RegistrationConfig::SELF_SERVICE
        )));
        if (!in_array($coreRegistrationMode, [RegistrationConfig::SELF_SERVICE, RegistrationConfig::APPROVAL], true)) {
            $coreRegistrationMode = RegistrationConfig::SELF_SERVICE;
        }

        return new CoreAuthPolicyExtensionModule(
            $services['theme'],
            $services['admin_menu'],
            $services['auth'],
            $services['access'],
            $services['security'],
            $services['audit'],
            $services['providers'],
            $userAdministration,
            $settings,
            $policy,
            $services['template_cache'],
            $coreRegistrationMode,
        );
    },
    ],
];
