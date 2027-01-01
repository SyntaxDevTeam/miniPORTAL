<?php

declare(strict_types=1);

namespace SyntaxDevTeam\Cms\Modules\CoreAuth;

use SyntaxDevTeam\Cms\Core\Request;

/**
 * Operations that could take over the server or other accounts need a recent sign-in with the provider.
 * A stolen session cookie or a remembered device is not enough once the confirmation expires.
 */
final class IdentityConfirmation
{
    /** One confirmation covers a working day. */
    public const int VALID_SECONDS = 28800;

    /** A form opened in time may still be sent, so that long edits are not lost. */
    public const int FORM_SECONDS = 32400;

    private const string SESSION_KEY = '_miniportal_identity_confirmed_at';
    private const string SESSION_TARGET = '_miniportal_identity_confirm_target';

    public static function requires(Request $request): bool
    {
        $path = rtrim($request->path(), '/');
        $write = !in_array($request->method(), ['GET', 'HEAD'], true);
        if (preg_match('~\A/admin/database(?:/|\z)~', $path) === 1
            || in_array($path, [
                '/admin/remote-terminal',
                '/admin/remote-terminal/launch',
                '/admin/remote-terminal/resume',
                '/admin/users/edit',
                '/admin/roles/edit',
                '/admin/system-updates',
            ], true)
            // A new sign-in method would let its owner pass every later confirmation.
            || preg_match('~\A/admin/identity/(?:[a-z]+/link|unlink)\z~', $path) === 1
        ) {
            return true;
        }

        return $write && (preg_match('~\A/admin/(?:users|modules|system-updates)/~', $path) === 1
            || $path === '/admin/roles/delete'
            || ($path === '/admin/settings' && $request->postString('settings_scope') === 'oauth'));
    }

    public static function isValid(Request $request, ?int $now = null): bool
    {
        $confirmedAt = $_SESSION[self::SESSION_KEY] ?? null;
        $age = is_int($confirmedAt) ? ($now ?? time()) - $confirmedAt : -1;
        $limit = in_array($request->method(), ['GET', 'HEAD'], true) ? self::VALID_SECONDS : self::FORM_SECONDS;

        return $age >= 0 && $age <= $limit;
    }

    public static function mark(?int $now = null): void
    {
        $_SESSION[self::SESSION_KEY] = $now ?? time();
    }

    public static function forget(): void
    {
        unset($_SESSION[self::SESSION_KEY], $_SESSION[self::SESSION_TARGET]);
    }

    /** Remembers where to return. A sent form is not repeated: the user goes back to its page. */
    public static function rememberTarget(Request $request): void
    {
        $path = rtrim($request->path(), '/');
        if (in_array($request->method(), ['GET', 'HEAD'], true)) {
            $query = $request->queryStrings();
            unset($query['route']);
            $target = 'index.php?route=' . $path . ($query === [] ? '' : '&' . http_build_query($query));
        } else {
            $target = 'index.php?route=' . match (true) {
                str_starts_with($path, '/admin/identity/') => '/admin/identities',
                default => implode('/', array_slice(explode('/', $path), 0, 3)),
            };
        }
        $_SESSION[self::SESSION_TARGET] = strlen($target) <= 2000 ? $target : 'index.php?route=/admin';
    }

    public static function consumeTarget(): string
    {
        $target = $_SESSION[self::SESSION_TARGET] ?? null;
        unset($_SESSION[self::SESSION_TARGET]);

        return is_string($target) && str_starts_with($target, 'index.php?route=/admin') ? $target : 'index.php?route=/admin';
    }
}
