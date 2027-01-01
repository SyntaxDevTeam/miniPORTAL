<?php declare(strict_types=1);
$variant = in_array($data['variant'], ['success','danger','warning','info'], true) ? $data['variant'] : 'info';
$parts = preg_split("/\R{2,}/", (string) $data['message']) ?: [$data['message']];
?><div class="alert alert-<?= $escape($variant) ?>" role="status"><p class="mb-0"><?= nl2br($escape(array_shift($parts) ?? ''), false) ?></p><?php foreach ($parts as $part): ?><pre class="alert-command mt-3 mb-0"><code><?= $escape(trim($part)) ?></code></pre><?php endforeach; ?></div>