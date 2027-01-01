<?php declare(strict_types=1);
$safeId = preg_replace('/[^a-zA-Z0-9_-]+/', '-', (string) $data['id']) ?? 'loading-state';
$variant = in_array($data['variant'], ['panel','inline'], true) ? $data['variant'] : 'panel';
?><div id="<?= $escape(trim($safeId, '-')) ?>" class="admin-loading-state admin-loading-state--<?= $escape($variant) ?>" role="status" aria-live="polite" aria-busy="true"><span class="spinner-border spinner-border-sm" aria-hidden="true"></span><span><?= $escape($data['label']) ?></span></div>