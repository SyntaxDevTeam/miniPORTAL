<?php
declare(strict_types=1);

$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<?php if ($label !== ''): ?>
<details class="mb-3">
    <summary><?= $escape($label) ?></summary>
<?php endif; ?>
<pre class="text-reset border rounded p-3 mt-2 overflow-auto" tabindex="0"><?= $escape($text) ?></pre>
<?php if ($label !== ''): ?>
</details>
<?php endif; ?>
