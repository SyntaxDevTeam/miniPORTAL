<?php
/** Historia operacji Managera SQL. */
$link = static fn (array $changes): string => $url('history', '', '', array_filter($changes + ['q' => $data['search'], 'sort' => $data['sort'], 'dir' => $data['direction']], static fn (mixed $value): bool => $value !== ''));
$headings = ['created_at' => 'Czas', 'display_name' => 'Użytkownik', 'operation' => 'Operacja', 'target_table' => 'Tabela', 'result' => 'Wynik', 'rows_count' => 'Wiersze'];
?>
<form class="dbm-toolbar" method="get" action="<?= $e($model['base']) ?>"><input type="hidden" name="view" value="history">
  <label class="dbm-filter"><?= $icon('search') ?><input type="search" name="q" value="<?= $e($data['search']) ?>" placeholder="Szukaj w historii" aria-label="Szukaj w historii"></label>
  <button type="submit" class="dbm-button"><span>Szukaj</span></button><span class="dbm-muted"><?= $number($data['total']) ?> wpisów</span></form>
<?php if ($data['entries'] === []): ?><div class="dbm-notice"><?= $icon('info') ?><p>Brak wpisów w historii.</p></div><?php else: ?>
<div class="dbm-grid-scroll"><table class="dbm-grid" data-sortable="false"><thead><tr><?php foreach ($headings as $key => $label): $sorted = $data['sort'] === $key; ?><th<?= $key === 'rows_count' ? ' class="is-number"' : '' ?><?= $sorted ? ' aria-sort="' . ($data['direction'] === 'asc' ? 'ascending' : 'descending') . '"' : '' ?>><a href="<?= $link(['sort' => $key, 'dir' => $sorted && $data['direction'] === 'desc' ? 'asc' : 'desc']) ?>"><?= $label ?></a></th><?php endforeach; ?><th>Zapytanie lub komunikat</th></tr></thead><tbody>
<?php foreach ($data['entries'] as $row): $sql = (string) ($row['sql_text'] ?? $row['sql_preview'] ?? ''); ?><tr><td class="is-time"><?= $e($row['created_at']) ?></td><td><?= $e($row['display_name'] ?? 'Usunięte konto') ?></td><td><?= $e($row['operation']) ?></td>
  <td class="is-wrap"><?= $e(trim(($row['database_name'] ?? '') . '.' . $row['target_table'], '.')) ?></td><td><span class="dbm-tag<?= $row['result'] === 'success' ? ' is-success' : ' is-danger' ?>"><?= $row['result'] === 'success' ? 'wykonano' : 'błąd' ?></span></td><td class="is-number"><?= $number($row['rows_count']) ?></td>
  <td class="is-wrap"><?= ($row['message'] ?? '') !== '' ? '<p>' . $e($row['message']) . '</p>' : '' ?><?= $sql !== '' ? '<code>' . $e(mb_strimwidth($sql, 0, 400, '…')) . '</code>' : '' ?>
    <?= $manage && $sql !== '' && strlen($sql) < 4000 && $row['operation'] === 'sql' ? '<a href="' . $url('sql', (string) ($row['database_name'] ?? ''), '', ['sql' => $sql]) . '">Otwórz w edytorze</a>' : '' ?></td></tr>
<?php endforeach; ?></tbody></table></div>
<?php if ($data['pages'] > 1): ?><nav class="dbm-pages" aria-label="Strony">
  <a class="dbm-tool"<?= $data['page'] > 1 ? ' href="' . $link(['page' => $data['page'] - 1]) . '"' : ' aria-disabled="true"' ?> aria-label="Poprzednia strona"><?= $icon('previous') ?></a><span>Strona <?= $data['page'] ?> z <?= $data['pages'] ?></span>
  <a class="dbm-tool"<?= $data['page'] < $data['pages'] ? ' href="' . $link(['page' => $data['page'] + 1]) . '"' : ' aria-disabled="true"' ?> aria-label="Następna strona"><?= $icon('next') ?></a></nav><?php endif; ?>
<?php endif; ?>
