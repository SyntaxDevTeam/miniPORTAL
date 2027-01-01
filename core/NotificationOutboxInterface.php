<?php

declare(strict_types=1);
namespace SyntaxDevTeam\Cms\Core;

interface NotificationOutboxInterface
{
    public const CAPABILITY = 'notification.outbox';
    /** Enqueue within the caller's domain transaction, without network I/O. */
    public function enqueue(string $key, string $event, array $payload): bool;
}
