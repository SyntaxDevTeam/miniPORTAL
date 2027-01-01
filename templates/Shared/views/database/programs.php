<?php
/** Wyzwalacze, procedury, funkcje i zdarzenia. */
$new = static fn (string $kind, string $label): string => '<a class="dbm-button" href="' . $url('sql', $database, $table, ['define' => $kind]) . '">' . $icon('plus') . '<span>' . $label . '</span></a>';
$tools = static fn (string $kind, string $name): string => '<a class="dbm-button is-quiet" href="' . $url('sql', $database, $table, ['define' => $kind, 'name' => $name]) . '">' . $icon('edit') . '<span>Zmień</span></a>'
    . $action(['action' => 'object.drop', 'kind' => $kind, 'name' => $name], 'Usuń', 'trash', 'is-quiet is-danger');
?>
<section class="dbm-card">
  <div class="dbm-card-head"><h2>Wyzwalacze</h2><?= $new('trigger', 'Nowy wyzwalacz') ?></div>
<?php if ($data['triggers'] === []): ?><p class="dbm-muted">Brak wyzwalaczy.</p><?php else: ?>
  <div class="dbm-grid-scroll"><table class="dbm-grid" data-sortable="false"><thead><tr><th>Nazwa</th><th>Tabela</th><th>Kiedy</th><th>Treść</th><th class="dbm-row-actions">Akcje</th></tr></thead><tbody>
<?php foreach ($data['triggers'] as $row): ?><tr><td><strong><?= $e($row['name']) ?></strong></td><td><a href="<?= $url('structure', $database, $row['table']) ?>"><?= $e($row['table']) ?></a></td><td><?= $e($row['timing'] . ' ' . $row['event']) ?></td>
    <td class="is-wrap"><code><?= $e(mb_strimwidth((string) $row['body'], 0, 200, '…')) ?></code></td><td class="dbm-row-actions"><?= $tools('trigger', $row['name']) ?></td></tr>
<?php endforeach; ?></tbody></table></div>
<?php endif; ?>
</section>
<?php if ($table === ''): ?>
<section class="dbm-card">
  <div class="dbm-card-head"><h2>Procedury i funkcje</h2><?= $new('procedure', 'Nowa procedura') . $new('function', 'Nowa funkcja') ?></div>
<?php if ($data['routines'] === []): ?><p class="dbm-muted">Brak procedur i funkcji.</p><?php else: ?>
  <div class="dbm-grid-scroll"><table class="dbm-grid" data-sortable="false"><thead><tr><th>Nazwa</th><th>Rodzaj</th><th>Zwraca</th><th>Komentarz</th><th class="dbm-row-actions">Akcje</th></tr></thead><tbody>
<?php foreach ($data['routines'] as $row): $kind = strtolower($row['type']); ?><tr><td><strong><?= $e($row['name']) ?></strong></td><td><?= $kind === 'procedure' ? 'Procedura' : 'Funkcja' ?></td><td><?= $e($row['returns'] ?? '–') ?></td><td class="is-wrap"><?= $e($row['comment']) ?></td>
    <td class="dbm-row-actions"><a class="dbm-button is-quiet" href="<?= $url('sql', $database, '', ['sql' => ($kind === 'procedure' ? 'CALL' : 'SELECT') . ' `' . str_replace('`', '``', $row['name']) . '`();']) ?>"><?= $icon('play') ?><span>Uruchom</span></a><?= $tools($kind, $row['name']) ?></td></tr>
<?php endforeach; ?></tbody></table></div>
<?php endif; ?>
</section>
<section class="dbm-card">
  <div class="dbm-card-head"><h2>Zdarzenia</h2><?= $new('event', 'Nowe zdarzenie') ?></div>
  <p class="dbm-muted">Harmonogram serwera: <?= in_array(strtoupper($data['scheduler']), ['ON', '1'], true) ? 'włączony' : 'wyłączony, zdarzenia nie uruchomią się same' ?>.</p>
<?php if ($data['events'] !== []): ?>
  <div class="dbm-grid-scroll"><table class="dbm-grid" data-sortable="false"><thead><tr><th>Nazwa</th><th>Stan</th><th>Termin</th><th class="dbm-row-actions">Akcje</th></tr></thead><tbody>
<?php foreach ($data['events'] as $row): ?><tr><td><strong><?= $e($row['name']) ?></strong></td><td><?= $e($row['status']) ?></td><td><?= $e($row['schedule']) ?></td><td class="dbm-row-actions"><?= $tools('event', $row['name']) ?></td></tr><?php endforeach; ?></tbody></table></div>
<?php endif; ?>
</section>
<?php endif; ?>
