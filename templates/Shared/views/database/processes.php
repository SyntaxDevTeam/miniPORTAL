<?php /** Połączenia widoczne dla konta portalu. */ ?>
<div class="dbm-toolbar"><a class="dbm-button" href="<?= $url('processes') ?>"><?= $icon('refresh') ?><span>Odśwież</span></a><span class="dbm-muted">Bez uprawnienia PROCESS konto portalu widzi tylko własne połączenia.</span></div>
<div class="dbm-grid-scroll"><table class="dbm-grid" data-sortable="false"><thead><tr><th class="is-number">ID</th><th>Konto</th><th>Baza</th><th>Polecenie</th><th class="is-number">Czas (s)</th><th>Stan</th><th>Zapytanie</th><th class="dbm-row-actions">Akcje</th></tr></thead><tbody>
<?php foreach ($data['processes'] as $row): ?><tr><td class="is-number"><?= $e($row['Id']) ?></td><td><?= $e($row['User'] . '@' . $row['Host']) ?></td><td><?= $e($row['db'] ?? '–') ?></td><td><?= $e($row['Command']) ?></td><td class="is-number"><?= $number($row['Time']) ?></td>
  <td><?= $e($row['State'] ?? '') ?></td><td class="is-wrap"><code><?= $e(mb_strimwidth((string) ($row['Info'] ?? ''), 0, 400, '…')) ?></code></td><td class="dbm-row-actions"><?= $action(['action' => 'process.kill', 'id' => (string) $row['Id']], 'Zakończ', 'close', 'is-quiet is-danger') ?></td></tr>
<?php endforeach; ?></tbody></table></div>
