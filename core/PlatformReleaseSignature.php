<?php

declare(strict_types=1);

namespace SyntaxDevTeam\Cms\Core;

use RuntimeException;

/**
 * RSA-SHA256 signature of one platform release. The checksum comes from the same server as the archive,
 * so only a signature made with a key kept away from that server proves who published it.
 */
final class PlatformReleaseSignature
{
    /** @param array<string, mixed> $release catalog entry */
    public static function payload(array $release, string $signedAt): string
    {
        // The prefix keeps a module signature from being accepted as a platform signature.
        return "miniportal-platform-release\n" . json_encode([
            'version' => (string) $release['version'],
            'minimum_version' => (string) $release['minimum_version'],
            'filename' => (string) $release['filename'],
            'checksum' => (string) $release['checksum'],
            'signed_at' => $signedAt,
        ], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    /**
     * @param array<string, mixed> $release
     * @return array{key_id:string,signed_at:string,value:string}
     */
    public static function sign(array $release, string $keyId, string $privateKeyPem): array
    {
        $signedAt = gmdate('Y-m-d\TH:i:s+00:00');
        $key = openssl_pkey_get_private($privateKeyPem);
        if ($key === false || !openssl_sign(self::payload($release, $signedAt), $value, $key, OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('Nie można podpisać wydania tym kluczem.');
        }

        return ['key_id' => $keyId, 'signed_at' => $signedAt, 'value' => base64_encode($value)];
    }

    /**
     * @param array<string, mixed> $release
     * @param array<string, array{public_key:string,status?:string}> $trusted
     */
    public static function assertTrusted(array $release, array $trusted): void
    {
        $signature = is_array($release['signature'] ?? null) ? $release['signature'] : null;
        if ($signature === null) {
            throw new RuntimeException("Wydanie {$release['version']} nie ma podpisu wydawcy. Aktualizacja została odrzucona.");
        }
        $publisher = $trusted[(string) ($signature['key_id'] ?? '')] ?? null;
        if (!is_array($publisher) || !in_array($publisher['status'] ?? 'active', ['active', 'retired'], true)) {
            throw new RuntimeException("Wydanie {$release['version']} podpisał nieznany albo wycofany klucz. Aktualizacja została odrzucona.");
        }
        $value = base64_decode((string) ($signature['value'] ?? ''), true);
        if (!is_string($value) || openssl_verify(
            self::payload($release, (string) ($signature['signed_at'] ?? '')),
            $value,
            (string) $publisher['public_key'],
            OPENSSL_ALGO_SHA256
        ) !== 1) {
            throw new RuntimeException("Podpis wydania {$release['version']} jest nieprawidłowy. Aktualizacja została odrzucona.");
        }
    }
}
