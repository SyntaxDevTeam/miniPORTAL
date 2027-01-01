<?php
/** Dane tabeli z edycją w komórkach. */
$state = $data['state'];
$link = static fn (array $changes): string => $url('browse', $database, $table, array_filter($changes + $state, static fn (mixed $value): bool => $value !== null && $value !== ''));
$choices = static function (array $column): array {
    if (!in_array($column['type'], ['enum', 'set'], true)) {
        return [];
    }
    preg_match_all("/'((?:[^'\\\\]|\\\\.|'')*)'/", $column['length'], $matches);
    return array_map(static fn (string $value): string => str_replace("''", "'", $value), $matches[1]);
};
$meta = [];
foreach ($data['columns'] as $name => $column) {
    $meta[] = [
        'name' => (string) $name, 'type' => $column['full_type'], 'nullable' => $column['nullable'], 'binary' => $data['binary'][$name],
        'readonly' => $column['generated'] !== '', 'choices' => $choices($column), 'multiple' => $column['type'] === 'set',
        'long' => preg_match('/text|json|blob/', $column['type']) === 1,
    ];
}
$first = ($data['page'] - 1) * $data['per_page'];
$editable = $data['editable'];
?>
<div class="dbm-query">
  <code><?= $e($data['sql']) ?></code>
  <div class="dbm-query-actions">
    <span class="dbm-muted"><?= $data['rows'] === [] ? 'Brak wierszy' : 'Wiersze ' . $number($first + 1) . '–' . $number($first + count($data['rows'])) ?> z <?= ($data['exact'] ? '' : 'około ') . $number($data['total']) ?> · <?= $e(str_replace('.', ',', (string) $data['time'])) ?> ms</span>
<?php if ($manage): ?>
    <a href="<?= $url('sql', $database, $table, ['sql' => $data['query']]) ?>"><?= $icon('edit') ?>Edytuj</a>
    <a href="<?= $url('sql', $database, $table, ['sql' => 'EXPLAIN ' . $data['query'], 'run' => 1]) ?>"><?= $icon('info') ?>Wyjaśnij</a>
<?php endif; ?>
    <a href="<?= $link(['page' => $data['page']]) ?>"><?= $icon('refresh') ?>Odśwież</a>
  </div>
</div>
<?php if ($data['filters'] !== []): ?>
<div class="dbm-chips"><span class="dbm-muted">Filtry<?= isset($state['match']) ? ' (dowolny)' : '' ?>:</span>
<?php foreach ($data['filters'] as $index => $filter):
    $rest = $data['filters'];
    unset($rest[$index]);
    $rest = $rest === [] ? null : json_encode(array_map(static fn (array $item): array => array_values($item), array_values($rest)), JSON_UNESCAPED_UNICODE); ?>
  <a href="<?= $link(['filters' => $rest]) ?>" title="Usuń ten filtr"><?= $e(($filter['column'] === '*' ? 'dowolna kolumna' : $filter['column']) . ' ' . $data['operators'][$filter['operator']] . ' ' . $filter['value']) ?><?= $icon('close') ?></a>
<?php endforeach; ?>
  <a class="is-plain" href="<?= $url('search', $database, $table, ['filters' => $state['filters'] ?? '']) ?>">Zmień filtry</a>
</div>
<?php endif; ?>
<?php if ($editable && !$data['unique']): ?>
<div class="dbm-notice is-warning"><?= $icon('warning') ?><p>Ta tabela nie ma klucza. Wiersz jest rozpoznawany po wszystkich wartościach, więc z kilku identycznych zmieni się jeden.</p></div>
<?php endif; ?>
<div class="dbm-toolbar">
  <nav class="dbm-pages" aria-label="Strony">
<?php foreach ([['first', 1, 'Pierwsza strona', $data['page'] > 1], ['previous', $data['page'] - 1, 'Poprzednia strona', $data['page'] > 1]] as [$symbol, $target, $label, $enabled]): ?>
    <a class="dbm-tool"<?= $enabled ? ' href="' . $link(['page' => $target]) . '"' : ' aria-disabled="true"' ?> title="<?= $label ?>" aria-label="<?= $label ?>"><?= $icon($symbol) ?></a>
<?php endforeach; ?>
    <label>Strona <input type="number" min="1" max="<?= $data['pages'] ?>" value="<?= $data['page'] ?>" aria-label="Numer strony" data-dbm-go="<?= $link(['page' => null]) ?>"> z <?= $number($data['pages']) ?></label>
<?php foreach ([['next', $data['page'] + 1, 'Następna strona', $data['page'] < $data['pages']], ['last', $data['pages'], 'Ostatnia strona', $data['page'] < $data['pages']]] as [$symbol, $target, $label, $enabled]): ?>
    <a class="dbm-tool"<?= $enabled ? ' href="' . $link(['page' => $target]) . '"' : ' aria-disabled="true"' ?> title="<?= $label ?>" aria-label="<?= $label ?>"><?= $icon($symbol) ?></a>
<?php endforeach; ?>
  </nav>
  <label>Wierszy <select data-dbm-jump aria-label="Liczba wierszy na stronie"><?php foreach ($data['page_sizes'] as $amount): ?><option value="<?= $link(['per_page' => $amount, 'page' => null]) ?>"<?= $amount === $data['per_page'] ? ' selected' : '' ?>><?= $amount ?></option><?php endforeach; ?></select></label>
  <label class="dbm-filter"><?= $icon('search') ?><input type="search" placeholder="Filtruj tę stronę" aria-label="Filtruj wiersze na tej stronie" data-dbm-filter-rows></label>
  <a class="dbm-button is-quiet" href="<?= $link(['full' => isset($state['full']) ? null : '1', 'page' => $data['page']]) ?>"><?= $icon('full') ?><span><?= isset($state['full']) ? 'Skrócone teksty' : 'Pełne teksty' ?></span></a>
</div>
<form data-dbm-bulk="rows">
  <div class="dbm-grid-scroll is-tall">
    <table class="dbm-grid is-data" data-sortable="false" data-dbm-grid data-editable="<?= $editable ? '1' : '' ?>">
      <thead><tr><?php if ($editable): ?><th class="is-check"><input type="checkbox" aria-label="Zaznacz wszystkie wiersze" data-dbm-check-all></th><th class="is-actions"><span class="visually-hidden">Akcje</span></th><?php endif; ?>
<?php foreach ($data['columns'] as $name => $column): $sorted = $data['sort'] === (string) $name; ?>
        <th<?= $data['numeric'][$name] ? ' class="is-number"' : '' ?><?= $sorted ? ' aria-sort="' . ($data['direction'] === 'asc' ? 'ascending' : 'descending') . '"' : '' ?>>
          <a href="<?= $link(['sort' => (string) $name, 'dir' => $sorted && $data['direction'] === 'asc' ? 'desc' : 'asc', 'page' => null]) ?>" title="<?= $e($column['full_type'] . ($column['comment'] !== '' ? ' · ' . $column['comment'] : '')) ?>"><?= $column['key'] === 'PRI' ? $icon('key') : '' ?><?= $e($name) ?></a></th>
<?php endforeach; ?></tr></thead>
      <tbody>
<?php foreach ($data['rows'] as $row): $keys = $editable ? json_encode([$row['key']], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) : ''; ?>
        <tr<?= $editable ? ' data-key="' . $json($row['key']) . '"' : '' ?>>
<?php if ($editable): ?>
          <td class="is-check"><input type="checkbox" aria-label="Zaznacz wiersz" data-dbm-check></td>
          <td class="is-actions"><a class="dbm-tool" href="<?= $url('rows', $database, $table, ['keys' => $keys]) ?>" title="Edytuj" aria-label="Edytuj wiersz" data-dbm-row-link="edit"><?= $icon('edit') ?></a><a class="dbm-tool" href="<?= $url('rows', $database, $table, ['keys' => $keys, 'mode' => 'copy']) ?>" title="Kopiuj" aria-label="Kopiuj wiersz" data-dbm-row-link="copy"><?= $icon('copy') ?></a><button type="button" class="dbm-tool is-danger" title="Usuń" aria-label="Usuń wiersz" data-dbm-delete-row><?= $icon('trash') ?></button></td>
<?php endif; ?>
<?php foreach ($row['cells'] as $name => $value):
    $class = $data['numeric'][$name] ? 'is-number' : '';
    if ($value === null) {
        echo '<td class="' . $class . ' is-null">NULL</td>';
    } elseif (is_array($value)) {
        echo '<td class="is-long" data-size="' . (int) $value['size'] . '">' . $e(isset($value['hex']) ? ($value['size'] > 32 ? '[dane binarne, ' . $size($value['size']) . ']' : '0x' . $value['hex']) : $value['text'] . '…') . '</td>';
    } elseif (isset($data['links'][$name])) {
        [$linkDatabase, $linkTable, $linkColumn] = $data['links'][$name];
        echo '<td class="' . $class . '"><a href="' . $url('browse', $linkDatabase, $linkTable, ['filters' => json_encode([[$linkColumn, '=', $value]], JSON_UNESCAPED_UNICODE)]) . '" title="Pokaż w tabeli ' . $e($linkTable) . '">' . $e($value) . '</a></td>';
    } else {
        echo '<td' . ($class !== '' ? ' class="' . $class . '"' : '') . '>' . $e($value) . '</td>';
    }
endforeach; ?>
        </tr>
<?php endforeach; ?>
      </tbody>
    </table>
<?php if ($data['rows'] === []): ?>
    <p class="dbm-empty"><?= $data['filters'] === [] ? 'Tabela jest pusta.' : 'Żaden wiersz nie pasuje do filtrów.' ?></p>
<?php endif; ?>
  </div>
<?php if ($data['rows'] !== []): ?>
  <div class="dbm-selection" data-dbm-selection>
<?php if ($editable): ?>
    <span data-dbm-selected>Zaznaczone: 0</span>
    <button type="button" class="dbm-button" data-dbm-rows="edit" disabled><?= $icon('edit') ?><span>Edytuj</span></button>
    <button type="button" class="dbm-button" data-dbm-rows="copy" disabled><?= $icon('copy') ?><span>Kopiuj</span></button>
    <button type="button" class="dbm-button is-danger" data-dbm-rows="delete" disabled><?= $icon('trash') ?><span>Usuń</span></button>
    <button type="button" class="dbm-button" data-dbm-rows="export" disabled><?= $icon('download') ?><span>Eksport</span></button>
<?php endif; ?>
<?php if ($manage): ?>
    <span class="dbm-export-all">Wszystkie pasujące:
      <button type="button" class="dbm-button is-quiet" data-dbm-export-query="csv" data-sql="<?= $e($data['query']) ?>"><?= $icon('download') ?><span>CSV</span></button>
      <button type="button" class="dbm-button is-quiet" data-dbm-export-query="json" data-sql="<?= $e($data['query']) ?>"><?= $icon('download') ?><span>JSON</span></button></span>
<?php endif; ?>
  </div>
<?php endif; ?>
</form>
<?php if ($editable): ?><p class="dbm-muted">Kliknij komórkę dwa razy, aby ją zmienić. Enter zapisuje, Esc anuluje.</p><?php endif; ?>
<script type="application/json" data-dbm-columns><?= json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE) ?></script>
