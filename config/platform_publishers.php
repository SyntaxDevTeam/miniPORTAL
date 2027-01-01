<?php

declare(strict_types=1);

// Keys allowed to sign platform releases: config/keys/<key id>-public.pem with an id starting with "syntaxdevteam-platform-".
// Module publishers are a separate list; their keys cannot replace the core. A withdrawn key gets the status "revoked".
$statuses = [];

$publishers = [];
foreach (glob(__DIR__ . '/keys/syntaxdevteam-platform-*-public.pem') ?: [] as $file) {
    $keyId = basename($file, '-public.pem');
    $publishers[$keyId] = [
        'public_key' => (string) file_get_contents($file),
        'status' => $statuses[$keyId] ?? 'active',
    ];
}

return $publishers;
