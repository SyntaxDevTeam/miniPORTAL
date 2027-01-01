<?php
/** Formularz kolumn: nowa tabela, nowe kolumny albo zmiana jednej. */
$editing = $data['editing'];
$isNew = $table === '';
$defaults = ['none' => 'Brak', 'value' => 'Wartość', 'null' => 'NULL', 'now' => 'CURRENT_TIMESTAMP', 'expression' => 'Wyrażenie SQL'];
?>
<form class="dbm-card" data-dbm-form="<?= $isNew ? 'table.create' : ($editing !== '' ? 'columns.change' : 'columns.add') ?>">
  <h2><?= $isNew ? 'Nowa tabela' : ($editing !== '' ? 'Zmiana kolumny „' . $e($editing) . '”' : 'Nowe kolumny') ?></h2>
<?php if ($isNew): ?>
  <div class="dbm-form"><label><span>Nazwa tabeli</span><input name="name" value="<?= $e($data['name']) ?>" maxlength="64" required autocomplete="off"></label></div>
<?php elseif ($editing !== ''): ?>
  <input type="hidden" name="column" value="<?= $e($editing) ?>">
<?php else: ?>
  <div class="dbm-form"><label><span>Położenie</span><select name="position"><option value="">na końcu tabeli</option><option value=":first"<?= $data['position'] === ':first' ? ' selected' : '' ?>>na początku tabeli</option>
<?php foreach ($data['existing'] as $name): ?><option value="<?= $e($name) ?>"<?= $data['position'] === $name ? ' selected' : '' ?>>po „<?= $e($name) ?>”</option><?php endforeach; ?></select></label></div>
<?php endif; ?>
  <div class="dbm-column-list" data-dbm-repeat>
<?php foreach ($data['rows'] as $index => $column):
    $field = 'columns[' . $index . ']';
    $isNow = $column['default_kind'] === 'expression' && stripos($column['default'], 'current_timestamp') === 0;
    $kind = $isNow ? 'now' : $column['default_kind']; ?>
    <fieldset class="dbm-column" data-dbm-column>
      <legend class="visually-hidden">Kolumna <?= $index + 1 ?></legend>
      <label class="is-name"><span>Nazwa</span><input name="<?= $field ?>[name]" value="<?= $e($column['name']) ?>" maxlength="64" autocomplete="off"<?= $editing !== '' || $index === 0 ? ' required' : '' ?>></label>
      <label><span>Typ</span><select name="<?= $field ?>[type]" data-dbm-type><?php foreach ($data['types'] as $group => $types): ?><optgroup label="<?= $e($group) ?>"><?= $options(array_combine($types, array_map(strtoupper(...), $types)), $column['type'], true) ?></optgroup><?php endforeach; ?></select></label>
      <label><span data-dbm-length-label>Długość lub wartości</span><input name="<?= $field ?>[length]" value="<?= $e($column['length']) ?>" autocomplete="off" data-dbm-length></label>
      <label><span>Domyślnie</span><select name="<?= $field ?>[default_kind]" data-dbm-default><?= $options($defaults, $kind, true) ?></select></label>
      <label data-dbm-default-value><span>Wartość domyślna</span><input name="<?= $field ?>[default]" value="<?= $e($isNow ? '' : $column['default']) ?>" autocomplete="off"></label>
      <div class="dbm-checks">
        <label class="dbm-check"><input type="checkbox" name="<?= $field ?>[nullable]"<?= $column['nullable'] ? ' checked' : '' ?>>NULL</label>
        <label class="dbm-check" title="AUTO_INCREMENT"><input type="checkbox" name="<?= $field ?>[auto_increment]"<?= $column['auto_increment'] ? ' checked' : '' ?>>A_I</label>
      </div>
<?php if ($editing === ''): ?>
      <label><span>Indeks</span><select name="<?= $field ?>[index]"><?= $options(['' => 'Brak', 'primary' => 'Klucz główny', 'unique' => 'Unikalny', 'index' => 'Zwykły', 'fulltext' => 'Pełnotekstowy'], '', true) ?></select></label>
<?php else: ?>
      <label><span>Przenieś</span><select name="<?= $field ?>[position]"><option value="">bez zmian</option><option value=":first">na początek</option>
<?php foreach ($data['existing'] as $name): if ($name === $editing) { continue; } ?><option value="<?= $e($name) ?>">po „<?= $e($name) ?>”</option><?php endforeach; ?></select></label>
<?php endif; ?>
      <details class="dbm-details"<?= $column['comment'] !== '' || $column['generated'] !== '' || $column['on_update'] !== '' || $column['attribute'] !== '' ? ' open' : '' ?>><summary><span>Więcej ustawień</span></summary>
        <div class="dbm-form">
          <label><span>Atrybut</span><select name="<?= $field ?>[attribute]"><?= $options(['' => 'Brak', 'unsigned' => 'UNSIGNED', 'unsigned zerofill' => 'UNSIGNED ZEROFILL'], $column['attribute'], true) ?></select></label>
          <label><span>Porównywanie napisów</span><select name="<?= $field ?>[collation]"><?= $collations($data['collations'], $column['collation'], 'Jak tabela') ?></select></label>
          <label><span>Komentarz</span><input name="<?= $field ?>[comment]" value="<?= $e($column['comment']) ?>" maxlength="1024"></label>
          <label><span>Wyliczana z wyrażenia</span><input name="<?= $field ?>[generated]" value="<?= $e($column['generated']) ?>" placeholder="np. cena * ilosc" autocomplete="off"></label>
          <div class="dbm-checks"><label class="dbm-check"><input type="checkbox" name="<?= $field ?>[stored]"<?= $column['stored'] ? ' checked' : '' ?>>Zapisuj wyliczoną wartość</label>
            <label class="dbm-check"><input type="checkbox" name="<?= $field ?>[on_update]"<?= $column['on_update'] !== '' ? ' checked' : '' ?>>Aktualizuj czas przy zmianie wiersza</label></div>
        </div>
      </details>
    </fieldset>
<?php endforeach; ?>
  </div>
<?php if ($editing === ''): ?>
  <button type="button" class="dbm-button" data-dbm-repeat-add><?= $icon('plus') ?><span>Kolejna kolumna</span></button>
<?php endif; ?>
<?php if ($isNew): ?>
  <div class="dbm-form">
    <label><span>Silnik</span><select name="options[engine]"><?= $options($data['engines'], 'InnoDB') ?></select></label>
    <label><span>Porównywanie napisów</span><select name="options[collation]"><?= $collations($data['collations'], '', 'Domyślne bazy') ?></select></label>
    <label><span>Komentarz tabeli</span><input name="options[comment]" maxlength="2048"></label>
  </div>
<?php endif; ?>
  <div class="dbm-actions">
    <button type="submit" class="dbm-button is-primary"><?= $icon('save') ?><span><?= $isNew ? 'Utwórz tabelę' : 'Zapisz' ?></span></button>
    <button type="button" class="dbm-button" data-dbm-preview><?= $icon('code') ?><span>Podgląd SQL</span></button>
    <a class="dbm-button is-quiet" href="<?= $url('structure', $database, $table) ?>"><span>Anuluj</span></a>
  </div>
</form>
