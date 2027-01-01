<?php

declare(strict_types=1);

namespace SyntaxDevTeam\Cms\Core;

/** Publisher ID of the site's own AdSense account. Empty means no ads, no ads.txt and no Google origins in CSP. */
final class AdSenseSettings
{
    public const KEY = 'public_adsense_client';
    public const WAIT_KEY = 'public_adsense_wait_for_consent';

    /** Accepts "ca-pub-…" and "pub-…"; returns the client form or an empty string. */
    public static function normalize(string $value): string
    {
        return preg_match('/\A(?:ca-)?pub-([0-9]{10,20})\z/', trim($value), $match) === 1 ? 'ca-pub-' . $match[1] : '';
    }

    /** @param array<string, mixed> $config */
    public static function client(array $config): string
    {
        $value = $config[self::KEY] ?? '';

        return is_scalar($value) ? self::normalize((string) $value) : '';
    }

    /** On unless switched off: a missing setting never starts ads before consent. @param array<string, mixed> $config */
    public static function waitsForConsent(array $config): bool
    {
        return ($config[self::WAIT_KEY] ?? '1') !== '0';
    }

    /** @param array<string, mixed> $config */
    public static function adsTxt(array $config): ?string
    {
        $client = self::client($config);

        // f08c47fec0942fa0 identifies Google as the seller; it is the same for every publisher.
        return $client === '' ? null : 'google.com, ' . substr($client, 3) . ", DIRECT, f08c47fec0942fa0\n";
    }
}
