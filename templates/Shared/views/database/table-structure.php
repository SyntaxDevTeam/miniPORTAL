<?php
/** Kolumny, indeksy i relacje tabeli. */
$isView = $data['info']['view'];
$editable = $manage && !$isView;
$primary = array_column($data['indexes']['PRIMARY']['columns'] ?? [], 'name');
$indexed = [];
foreach ($data['indexes'] as $index) {
    foreach ($index['columns'] as $part) {
        $indexed[$part['name']] = true;
    }
}
$kinds = ['primary' => 'Klucz główny', 'unique' => 'Unikalny', 'index' => 'Zwykły', 'fulltext' => 'Pełnotekstowy', 'spatial' => 'Przestrzenny'];
?>
<form data-dbm-bulk="columns">
  <div class="dbm-grid-scroll">
    <table class="dbm-grid" data-sortable="false">
      <thead><tr><?= $editable ? '<th class="is-check"><input type="checkbox" aria-label="Zaznacz wszystkie" data-dbm-check-all></th>' : '' ?>
        <th class="is-number">#</th><th>Nazwa</th><th>Typ</th><th>Porównywanie napisów</th><th>Null</th><th>Domyślnie</th><th>Dodatkowo</th><th>Komentarz</th><?= $editable ? '<th class="dbm-row-actions">Akcje</th>' : '' ?></tr></thead>
      <tbody>
<?php $position = 0; foreach ($data['columns'] as $column): $position++; $name = $column['name']; ?>
        <tr>
          <?= $editable ? '<td class="is-check"><input type="checkbox" value="' . $e($name) . '" aria-label="Zaznacz ' . $e($name) . '" data-dbm-check></td>' : '' ?>
          <td class="is-number"><?= $position ?></td>
          <td><strong><?= $e($name) ?></strong><?php if (in_array($name, $primary, true)): ?> <span class="dbm-key" title="Klucz główny"><?= $icon('key') ?></span><?php
            elseif (isset($indexed[$name])): ?> <span class="dbm-key is-secondary" title="Indeks"><?= $icon('key') ?></span><?php endif; ?></td>
          <td class="<?= strlen($column['full_type']) > 40 ? 'is-wrap' : 'is-type' ?>"><code><?= $e($column['full_type']) ?></code></td><td><?= $e($column['collation']) ?></td><td><?= $column['nullable'] ? 'Tak' : 'Nie' ?></td>
          <td><?= match ($column['default_kind']) {
              'null' => '<em>NULL</em>', 'value' => $e($column['default'] === '' ? "''" : $column['default']),
              'expression' => '<code>' . $e($column['default']) . '</code>', default => '<span class="dbm-muted">brak</span>',
          } ?></td>
          <td class="is-wrap"><?= $e(strtoupper($column['extra'])) ?><?= $column['generated'] !== '' ? ' <code>' . $e($column['generated']) . '</code>' : '' ?></td>
          <td class="is-wrap"><?= $e($column['comment']) ?></td>
<?php if ($editable): ?>
          <td class="dbm-row-actions">
            <a class="dbm-button is-quiet" href="<?= $url('columns', $database, $table, ['column' => $name]) ?>"><?= $icon('edit') ?><span>Zmień</span></a>
            <?= $action(['action' => 'columns.drop', 'columns' => [$name]], 'Usuń', 'trash', 'is-quiet is-danger') ?>
          </td>
<?php endif; ?>
        </tr>
<?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php if ($editable): ?>
  <div class="dbm-selection" data-dbm-selection><span data-dbm-selected>Zaznaczone: 0</span>
    <button type="button" class="dbm-button" data-dbm-index-selected="primary" disabled><?= $icon('key') ?><span>Klucz główny</span></button>
    <button type="button" class="dbm-button" data-dbm-index-selected="unique" disabled><span>Unikalny</span></button>
    <button type="button" class="dbm-button" data-dbm-index-selected="index" disabled><span>Indeks</span></button>
    <button type="button" class="dbm-button" data-dbm-index-selected="fulltext" disabled><span>Pełnotekstowy</span></button>
    <button type="button" class="dbm-button is-danger" data-dbm-drop-columns disabled><?= $icon('trash') ?><span>Usuń</span></button>
  </div>
<?php endif; ?>
</form>
<?php if ($editable): ?>
<form class="dbm-card dbm-inline" method="get" action="<?= $e($model['base']) ?>">
  <h2>Dodaj kolumny</h2>
  <input type="hidden" name="view" value="columns"><input type="hidden" name="db" value="<?= $e($database) ?>"><input type="hidden" name="table" value="<?= $e($table) ?>">
  <label class="is-short"><span>Liczba</span><input name="count" type="number" min="1" max="50" value="1"></label>
  <label><span>Położenie</span><select name="after"><option value="">na końcu tabeli</option><option value=":first">na początku tabeli</option>
<?php foreach ($data['columns'] as $column): ?><option value="<?= $e($column['name']) ?>">po „<?= $e($column['name']) ?>”</option><?php endforeach; ?></select></label>
  <button type="submit" class="dbm-button is-primary"><?= $icon('plus') ?><span>Dalej</span></button>
</form>
<?php endif; ?>
<?php if (!$isView): ?>
<div class="dbm-columns">
  <section class="dbm-card">
    <h2>Indeksy</h2>
<?php if ($data['indexes'] === []): ?>
    <p class="dbm-muted">Tabela nie ma indeksów. Bez klucza głównego wiersze są rozpoznawane po wszystkich wartościach.</p>
<?php else: ?>
    <div class="dbm-grid-scroll"><table class="dbm-grid" data-sortable="false"><thead><tr><th>Nazwa</th><th>Rodzaj</th><th>Kolumny</th><?= $editable ? '<th class="dbm-row-actions">Akcje</th>' : '' ?></tr></thead><tbody>
<?php foreach ($data['indexes'] as $index): ?>
      <tr><td><strong><?= $e($index['name']) ?></strong></td><td><?= $e($kinds[$index['kind']]) ?></td>
        <td class="is-wrap"><?= $e(implode(', ', array_map(static fn (array $part): string => $part['name'] . ($part['length'] !== null ? ' (' . $part['length'] . ')' : ''), $index['columns']))) ?></td>
<?php if ($editable): ?>
        <td class="dbm-row-actions"><button type="button" class="dbm-button is-quiet" data-dbm-edit-index="<?= $json($index) ?>"><?= $icon('edit') ?><span>Zmień</span></button>
          <?= $action(['action' => 'index.drop', 'name' => $index['name']], 'Usuń', 'trash', 'is-quiet is-danger') ?></td>
<?php endif; ?>
      </tr>
<?php endforeach; ?>
    </tbody></table></div>
<?php endif; ?>
<?php if ($editable): ?>
    <details class="dbm-details" data-dbm-index-form><summary><?= $icon('plus') ?><span>Dodaj indeks</span></summary>
      <form class="dbm-form" data-dbm-form="index.save">
        <input type="hidden" name="replaces" value="">
        <label><span>Rodzaj</span><select name="kind"><?= $options($kinds, 'index', true) ?></select></label>
        <label><span>Nazwa</span><input name="name" maxlength="64" placeholder="nadana przez serwer" autocomplete="off"></label>
        <div class="dbm-parts" data-dbm-repeat>
          <div class="dbm-part"><label><span>Kolumna</span><select name="columns[0][name]"><option value=""></option><?= $options(array_keys($data['columns']), '') ?></select></label>
            <label class="is-short"><span>Prefiks</span><input name="columns[0][length]" inputmode="numeric" placeholder="cała"></label></div>
        </div>
        <div class="dbm-actions"><button type="button" class="dbm-button" data-dbm-repeat-add><?= $icon('plus') ?><span>Kolejna kolumna</span></button>
          <button type="button" class="dbm-button" data-dbm-preview><?= $icon('code') ?><span>Podgląd SQL</span></button>
          <button type="submit" class="dbm-button is-primary"><?= $icon('save') ?><span>Zapisz indeks</span></button></div>
      </form>
    </details>
<?php endif; ?>
  </section>
  <section class="dbm-card">
    <h2>Relacje</h2>
<?php if ($data['foreign_keys'] === [] && $data['incoming'] === []): ?>
    <p class="dbm-muted">Tabela nie jest powiązana kluczami obcymi.</p>
<?php else: ?>
    <ul class="dbm-relations">
<?php foreach ($data['foreign_keys'] as $key): ?>
      <li><div><strong><?= $e(implode(', ', $key['columns'])) ?></strong> → <a href="<?= $url('structure', $key['ref_database'], $key['ref_table']) ?>"><?= $e($key['ref_table']) ?></a> (<?= $e(implode(', ', $key['ref_columns'])) ?>)
        <small><?= $e($key['name']) ?> · ON DELETE <?= $e($key['on_delete']) ?> · ON UPDATE <?= $e($key['on_update']) ?></small></div>
        <?= $editable ? $action(['action' => 'foreign.drop', 'name' => $key['name']], 'Usuń', 'trash', 'is-quiet is-danger') : '' ?></li>
<?php endforeach; foreach ($data['incoming'] as $key): ?>
      <li><div><a href="<?= $url('structure', $database, $key['table']) ?>"><?= $e($key['table']) ?></a> (<?= $e(implode(', ', $key['columns'])) ?>) → <strong><?= $e(implode(', ', $key['ref_columns'])) ?></strong>
        <small>Tabela „<?= $e($key['table']) ?>” wskazuje na tę tabelę</small></div></li>
<?php endforeach; ?>
    </ul>
<?php endif; ?>
<?php if ($editable): ?>
    <details class="dbm-details"><summary><?= $icon('plus') ?><span>Dodaj klucz obcy</span></summary>
      <form class="dbm-form" data-dbm-form="foreign.save">
        <div class="dbm-parts" data-dbm-repeat>
          <div class="dbm-part"><label><span>Kolumna</span><select name="columns[]" required><?= $options(array_keys($data['columns']), '') ?></select></label>
            <label><span>Kolumna docelowa</span><select name="ref_columns[]" data-dbm-ref-columns required></select></label></div>
        </div>
        <label><span>Tabela docelowa</span><select name="ref_table" data-dbm-ref-table required><option value=""></option><?= $options($data['tables'], '') ?></select></label>
        <label><span>Nazwa</span><input name="name" maxlength="64" placeholder="nadana przez serwer" autocomplete="off"></label>
        <label><span>Po usunięciu</span><select name="on_delete"><?= $options($data['rules'], 'RESTRICT') ?></select></label>
        <label><span>Po zmianie</span><select name="on_update"><?= $options($data['rules'], 'RESTRICT') ?></select></label>
        <div class="dbm-actions"><button type="button" class="dbm-button" data-dbm-repeat-add><?= $icon('plus') ?><span>Kolejna para</span></button>
          <button type="button" class="dbm-button" data-dbm-preview><?= $icon('code') ?><span>Podgląd SQL</span></button>
          <button type="submit" class="dbm-button is-primary"><?= $icon('save') ?><span>Dodaj klucz</span></button></div>
      </form>
    </details>
<?php endif; ?>
  </section>
</div>
<?php endif; ?>
<details class="dbm-card dbm-details"><summary><?= $icon('code') ?><span>Definicja SQL</span></summary>
  <pre class="dbm-code" tabindex="0"><?= $e($data['definition']) ?></pre>
<?php if ($manage && $isView): ?>
  <a class="dbm-button" href="<?= $url('sql', $database, '', ['define' => 'view', 'name' => $table]) ?>"><?= $icon('edit') ?><span>Zmień widok</span></a>
<?php endif; ?>
</details>
