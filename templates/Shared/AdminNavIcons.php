<?php

declare(strict_types=1);

namespace SyntaxDevTeam\Cms\Templates\Shared;

/**
 * Original outline icon set for the admin navigation (24×24, 1.75 stroke, currentColor).
 *
 * Icons are chosen by the menu item's route so modules stay free of presentation;
 * unknown routes keep the module's two-letter fallback.
 */
final class AdminNavIcons
{
    private const array SHAPES = [
        'dashboard' => '<rect x="3.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="3.5" width="7" height="4" rx="1.5"/><rect x="13.5" y="10.5" width="7" height="10" rx="1.5"/><rect x="3.5" y="13.5" width="7" height="7" rx="1.5"/>',
        'home' => '<path d="M4 10.5 12 4l8 6.5"/><path d="M6 9v10.5h12V9"/><path d="M10 19.5v-5h4v5"/>',
        'page' => '<path d="M14 3.5H7A1.5 1.5 0 0 0 5.5 5v14A1.5 1.5 0 0 0 7 20.5h10a1.5 1.5 0 0 0 1.5-1.5V8z"/><path d="M14 3.5V8h4.5"/><path d="M9 12.5h6M9 16h6"/>',
        'article' => '<rect x="3.5" y="4.5" width="17" height="15" rx="1.5"/><path d="M7 8.5h5v4H7z"/><path d="M15 8.5h2.5M15 12.5h2.5M7 16h10.5"/>',
        'book' => '<path d="M12 6.5C10.5 5 8 4.5 4 4.5v14c4 0 6.5.5 8 2 1.5-1.5 4-2 8-2v-14c-4 0-6.5.5-8 2z"/><path d="M12 6.5v14"/>',
        'folder' => '<path d="M3.5 7A1.5 1.5 0 0 1 5 5.5h4l2 2h8A1.5 1.5 0 0 1 20.5 9v9a1.5 1.5 0 0 1-1.5 1.5H5A1.5 1.5 0 0 1 3.5 18z"/>',
        'package' => '<path d="M12 3.5 20 7.5v9l-8 4-8-4v-9z"/><path d="m4 7.5 8 4 8-4M12 11.5v9"/>',
        'image' => '<rect x="3.5" y="4.5" width="17" height="15" rx="2"/><circle cx="9" cy="9.5" r="1.75"/><path d="m20.5 15.5-4.5-4.5-8.5 8.5"/>',
        'images' => '<rect x="6.5" y="6.5" width="14" height="13" rx="2"/><path d="M3.5 15.5v-10a2 2 0 0 1 2-2h11"/><path d="m20.5 16-4-4-6.5 7.5"/>',
        'paperclip' => '<path d="m19.5 11.5-7.4 7.4a4.5 4.5 0 0 1-6.4-6.4l7.6-7.6a3 3 0 0 1 4.2 4.2l-7.5 7.5a1.5 1.5 0 0 1-2.1-2.1l6.8-6.8"/>',
        'users' => '<circle cx="9" cy="8.5" r="3.5"/><path d="M3 19.5c.6-3.3 3-5 6-5s5.4 1.7 6 5"/><path d="M15.5 5.2a3.5 3.5 0 0 1 0 6.6M17.5 14.8c1.8.6 3.1 2.2 3.5 4.7"/>',
        'user' => '<circle cx="12" cy="8.5" r="4"/><path d="M4.5 20.5c.8-3.6 3.8-5.5 7.5-5.5s6.7 1.9 7.5 5.5"/>',
        'id-card' => '<rect x="3.5" y="5.5" width="17" height="14" rx="2"/><circle cx="9.5" cy="11" r="2.25"/><path d="M6 16.5c.5-1.6 1.8-2.5 3.5-2.5s3 .9 3.5 2.5M15 10h3M15 13.5h3"/>',
        'user-plus' => '<circle cx="10" cy="8.5" r="3.5"/><path d="M3.5 19.5c.6-3.3 3.1-5 6.5-5 1.4 0 2.6.3 3.6.9"/><path d="M18 14v6M15 17h6"/>',
        'user-check' => '<circle cx="10" cy="8.5" r="3.5"/><path d="M3.5 19.5c.6-3.3 3.1-5 6.5-5 1.4 0 2.6.3 3.6.9"/><path d="m15 17 2 2 4-4"/>',
        'shield' => '<path d="M12 3.5 19 6v5.5c0 4.3-2.9 7.6-7 9-4.1-1.4-7-4.7-7-9V6z"/><path d="m9 12 2 2 4-4"/>',
        'lock' => '<rect x="5" y="10.5" width="14" height="10" rx="2"/><path d="M8 10.5V8a4 4 0 0 1 8 0v2.5"/><path d="M12 14.5v2"/>',
        'eye-off' => '<path d="m3.5 3.5 17 17"/><path d="M10.6 5.6a9 9 0 0 1 1.4-.1c5 0 8.5 4.5 9.5 6.5a13 13 0 0 1-2.6 3.4M6.3 6.8C4.4 8.2 3.1 10.2 2.5 12c1 2 4.5 6.5 9.5 6.5 1.6 0 3-.4 4.3-1.1"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/>',
        'modules' => '<rect x="3.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="3.5" y="13.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="13.5" width="7" height="7" rx="1.5"/><path d="M17 3.5v7M13.5 7h7"/>',
        'refresh' => '<path d="M20 12a8 8 0 0 1-14.3 4.9"/><path d="M4 12a8 8 0 0 1 14.3-4.9"/><path d="M18.5 3.5v3.8h-3.8M5.5 20.5v-3.8h3.8"/>',
        'sliders' => '<path d="M4 6.5h9M17 6.5h3M4 12h3M11 12h9M4 17.5h11M19 17.5h1"/><circle cx="15" cy="6.5" r="2"/><circle cx="9" cy="12" r="2"/><circle cx="17" cy="17.5" r="2"/>',
        'list' => '<path d="M9 6.5h11M9 12h11M9 17.5h11M4.5 6.5h.01M4.5 12h.01M4.5 17.5h.01"/>',
        'clipboard' => '<rect x="5" y="4.5" width="14" height="16" rx="2"/><path d="M9 3.5h6v2.5H9z"/><path d="M8.5 11h7M8.5 14.5h7M8.5 18h4"/>',
        'clipboard-check' => '<rect x="5" y="4.5" width="14" height="16" rx="2"/><path d="M9 3.5h6v2.5H9z"/><path d="m9 13.5 2 2 4-4"/>',
        'chat' => '<path d="M20 11.5a7.5 7.5 0 0 1-11 6.6L4 19.5l1.4-4.6A7.5 7.5 0 1 1 20 11.5z"/><path d="M8.5 11.5h.01M12 11.5h.01M15.5 11.5h.01"/>',
        'message-alert' => '<path d="M4 5.5A1.5 1.5 0 0 1 5.5 4h13A1.5 1.5 0 0 1 20 5.5v10a1.5 1.5 0 0 1-1.5 1.5H9l-5 3.5z"/><path d="M12 7.5v4M12 14h.01"/>',
        'key' => '<circle cx="8" cy="15.5" r="4"/><path d="m10.9 12.6 8.6-8.6M16 7l2.5 2.5M14 9l1.8 1.8"/>',
        'certificate' => '<path d="M11 20.5H7A1.5 1.5 0 0 1 5.5 19V5A1.5 1.5 0 0 1 7 3.5h7L18.5 8v3"/><path d="M14 3.5V8h4.5"/><circle cx="16.5" cy="15" r="2.5"/><path d="m15 17-.8 3.5 2.3-1.2 2.3 1.2L18 17"/>',
        'gauge' => '<path d="M4.5 18a8.5 8.5 0 1 1 15 0"/><path d="m12 13.5 3.5-4"/><circle cx="12" cy="14" r="1.25"/>',
        'pulse' => '<path d="M3.5 12h4l2.5-6.5 4 13 2.5-6.5h4"/>',
        'terminal' => '<rect x="3.5" y="4.5" width="17" height="15" rx="2"/><path d="m7.5 9.5 3 2.5-3 2.5M12.5 15h4"/>',
        'console' => '<rect x="3" y="4" width="18" height="12.5" rx="2"/><path d="M8.5 20h7M12 16.5V20"/><path d="m7 8 2.5 2L7 12M11.5 12h4"/>',
        'database' => '<ellipse cx="12" cy="6" rx="7.5" ry="2.5"/><path d="M4.5 6v12c0 1.4 3.4 2.5 7.5 2.5s7.5-1.1 7.5-2.5V6"/><path d="M4.5 12c0 1.4 3.4 2.5 7.5 2.5s7.5-1.1 7.5-2.5"/>',
        'layout' => '<rect x="3.5" y="3.5" width="17" height="17" rx="2"/><path d="M3.5 9.5h17M9.5 9.5v11"/>',
        'help' => '<circle cx="12" cy="12" r="8.5"/><path d="M9.6 9.3a2.5 2.5 0 0 1 4.8 1c0 1.7-2.4 2.2-2.4 3.7"/><path d="M12 17h.01"/>',
        'link' => '<path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1"/><path d="M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/>',
        'calendar' => '<rect x="3.5" y="5" width="17" height="15.5" rx="2"/><path d="M3.5 10h17M8 3v4M16 3v4"/>',
        'globe' => '<circle cx="12" cy="12" r="8.5"/><path d="M3.5 12h17M12 3.5c2.3 2.3 3.5 5.2 3.5 8.5s-1.2 6.2-3.5 8.5c-2.3-2.3-3.5-5.2-3.5-8.5S9.7 5.8 12 3.5z"/>',
        'flask' => '<path d="M9.5 3.5v6L4.6 18a1.7 1.7 0 0 0 1.5 2.5h11.8a1.7 1.7 0 0 0 1.5-2.5l-4.9-8.5v-6"/><path d="M8 3.5h8M7.2 14.5h9.6"/>',
        'wand' => '<path d="m4 20 10-10M12.5 8.5l3 3"/><path d="M17 3.5v3M15.5 5h3M19.5 9.5v2M18.5 10.5h2M8.5 3.5v2M7.5 4.5h2"/>',
        'wallet' => '<path d="M18.5 7.5V6A1.5 1.5 0 0 0 17 4.5H5.5a2 2 0 0 0 0 4H19a1.5 1.5 0 0 1 1.5 1.5v8a1.5 1.5 0 0 1-1.5 1.5H5.5a2 2 0 0 1-2-2v-11"/><path d="M16.5 14h.01"/>',
        'card' => '<rect x="3" y="5.5" width="18" height="13" rx="2"/><path d="M3 10h18M7 14.5h3"/>',
        'bag' => '<path d="M5.5 7.5h13l-1 12.5h-11z"/><path d="M9 10V7a3 3 0 0 1 6 0v3"/>',
        'layers' => '<path d="m12 3.5 8.5 4.5-8.5 4.5L3.5 8z"/><path d="m3.5 12 8.5 4.5 8.5-4.5M3.5 16l8.5 4.5 8.5-4.5"/>',
        'server' => '<rect x="3.5" y="4" width="17" height="7" rx="1.5"/><rect x="3.5" y="13" width="17" height="7" rx="1.5"/><path d="M7 7.5h.01M7 16.5h.01"/>',
        'server-plus' => '<rect x="3.5" y="4" width="17" height="7" rx="1.5"/><path d="M3.5 18.5V15A1.5 1.5 0 0 1 5 13.5h7.5"/><path d="M7 7.5h.01M18 14v6M15 17h6"/>',
        'receipt' => '<path d="M5.5 3.5h13v17l-2.2-1.5-2.1 1.5-2.2-1.5-2.2 1.5-2.1-1.5-2.2 1.5z"/><path d="M9 8.5h6M9 12h6M9 15.5h3.5"/>',
        'tasks' => '<path d="m4 7 1.5 1.5 3-3M4 15l1.5 1.5 3-3"/><path d="M11.5 7h8.5M11.5 15h8.5"/>',
        'cpu' => '<rect x="6" y="6" width="12" height="12" rx="1.5"/><rect x="9.5" y="9.5" width="5" height="5" rx=".5"/><path d="M9.5 3v3M14.5 3v3M9.5 18v3M14.5 18v3M3 9.5h3M3 14.5h3M18 9.5h3M18 14.5h3"/>',
        'chart-line' => '<path d="M3.5 4v16.5H20"/><path d="m7 15 3.5-4 3 2.5L19 7"/>',
        'chart-bar' => '<path d="M3.5 20.5h17"/><rect x="5.5" y="11" width="3" height="7" rx=".5"/><rect x="10.5" y="6" width="3" height="12" rx=".5"/><rect x="15.5" y="13.5" width="3" height="4.5" rx=".5"/>',
        'plug' => '<path d="M9 3.5v4M15 3.5v4"/><path d="M6.5 7.5h11V11a5.5 5.5 0 0 1-11 0z"/><path d="M12 16.5v4"/>',
        'network' => '<rect x="9" y="3.5" width="6" height="5" rx="1"/><rect x="3.5" y="15.5" width="6" height="5" rx="1"/><rect x="14.5" y="15.5" width="6" height="5" rx="1"/><path d="M12 8.5V12M6.5 15.5V12h11v3.5"/>',
        'bot' => '<rect x="4.5" y="8" width="15" height="11.5" rx="2.5"/><path d="M12 5v3M9.5 13h.01M14.5 13h.01M2.5 13v2.5M21.5 13v2.5"/><circle cx="12" cy="4" r=".75"/>',
        'workflow' => '<rect x="3.5" y="3.5" width="6" height="6" rx="1.5"/><rect x="14.5" y="14.5" width="6" height="6" rx="1.5"/><path d="M6.5 9.5v4a3 3 0 0 0 3 3h5"/>',
        'coins' => '<ellipse cx="9" cy="7" rx="5.5" ry="2.5"/><path d="M3.5 7v4c0 1.4 2.5 2.5 5.5 2.5M3.5 11v4c0 1.4 2.5 2.5 5.5 2.5"/><ellipse cx="15" cy="13.5" rx="5.5" ry="2.5"/><path d="M9.5 13.5v4c0 1.4 2.5 2.5 5.5 2.5s5.5-1.1 5.5-2.5v-4"/>',
        'login' => '<path d="M14 4.5h4.5A1.5 1.5 0 0 1 20 6v12a1.5 1.5 0 0 1-1.5 1.5H14"/><path d="M4 12h10.5M11 8.5l3.5 3.5-3.5 3.5"/>',
        'badge-check' => '<circle cx="12" cy="12" r="8.5"/><path d="m8.5 12 2.5 2.5 4.5-5"/>',
    ];

    private const array ROUTES = [
        '/admin' => 'dashboard',
        '/admin/homepage' => 'home',
        '/admin/pages' => 'page',
        '/admin/articles' => 'article',
        '/admin/wikipedia' => 'book',
        '/admin/projects' => 'folder',
        '/admin/builds' => 'package',
        '/admin/media' => 'image',
        '/admin/gallery' => 'images',
        '/admin/files' => 'paperclip',
        '/admin/team' => 'id-card',
        '/admin/widgets' => 'layout',
        '/admin/help-center' => 'help',
        '/admin/cooperation' => 'link',
        '/admin/recruitment' => 'user-plus',
        '/admin/users' => 'users',
        '/admin/roles' => 'shield',
        '/admin/auth-policy' => 'lock',
        '/admin/account-privacy' => 'eye-off',
        '/account/privacy' => 'eye-off',
        '/admin/modules' => 'modules',
        '/admin/system-updates' => 'refresh',
        '/admin/settings' => 'sliders',
        '/admin/navigation' => 'list',
        '/admin/logs' => 'clipboard',
        '/admin/discord' => 'chat',
        '/admin/distribution-access' => 'key',
        '/admin/licenses' => 'certificate',
        '/admin/system-monitor' => 'gauge',
        '/admin/uptime' => 'pulse',
        '/admin/remote-terminal' => 'terminal',
        '/admin/database' => 'database',
        '/admin/plugin-translator' => 'globe',
        '/admin/plugin-generator' => 'wand',
        '/admin/syntax-lab' => 'flask',
        '/admin/wallets' => 'wallet',
        '/account/wallet' => 'wallet',
        '/admin/payments/provider-accounts' => 'card',
        '/admin/craft-payments' => 'card',
        '/admin/craft-catalog' => 'layers',
        '/admin/itemshop/plans' => 'layers',
        '/admin/hosting' => 'server',
        '/account/servers' => 'server',
        '/admin/craft-support' => 'message-alert',
        '/account/orders' => 'receipt',
        '/account/tasks' => 'tasks',
        '/account/itemshop' => 'bag',
        '/admin/moonvale-shop' => 'bag',
        '/admin/events' => 'calendar',
        '/admin/exams' => 'clipboard-check',
        '/admin/staff-exams' => 'clipboard-check',
        '/admin/minecraft-console' => 'console',
        '/admin/server-resources' => 'cpu',
        '/admin/minecraft-monitor' => 'chart-line',
        '/admin/plugin-stats' => 'chart-bar',
        '/admin/server-provisioner' => 'server-plus',
        '/admin/plugin-manager' => 'plug',
        '/admin/role-generator' => 'key',
        '/admin/node-manager' => 'network',
        '/admin/syntaxdev-bot' => 'bot',
        '/admin/econizer-bot-studio' => 'workflow',
        '/admin/econizer' => 'coins',
        '/admin/login-core' => 'login',
        '/admin/ssh-guard' => 'lock',
        '/minecraft/auth' => 'badge-check',
        '/admin/player-profile' => 'user',
        '/account/player-profile' => 'user',
        '/admin/server-staff' => 'user-check',
    ];

    /** Returns the SVG markup for a route, or null when the route has no icon. */
    public static function forRoute(string $route): ?string
    {
        $shape = self::SHAPES[self::ROUTES[$route] ?? ''] ?? null;

        return $shape === null ? null : '<svg class="admin-nav-svg" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" focusable="false">' . $shape . '</svg>';
    }

    /** @return array<string, string> route => icon name, for tests. */
    public static function routes(): array
    {
        return self::ROUTES;
    }

    public static function has(string $name): bool
    {
        return isset(self::SHAPES[$name]);
    }
}
