<?php
/** Dodawanie, edycja i kopiowanie wierszy. */
$mode = $data['mode'];
$titles = ['insert' => 'Nowy wiersz', 'edit' => count($data['rows']) > 1 ? 'Edycja wierszy' : 'Edycja wiersza', 'copy' => 'Kopia wiersza'];
?>
<form class="dbm-card" data-dbm-rows-form="<?= $e($mode) ?>">
  <h2><?= $titles[$mode] ?></h2>
<?php foreach ($data['rows'] as $index => $row): ?>
  <fieldset class="dbm-row-editor" data-dbm-row<?= $row['key'] !== null ? ' data-key="' . $json($row['key']) . '"' : '' ?>>
    <?= count($data['rows']) > 1 ? '<legend>Wiersz ' . ($index + 1) . '</legend>' : '' ?>
<?php foreach ($data['columns'] as $name => $column):
    $id = 'dbm-field-' . $index . '-' . $column['name'];
    $filled = $row['values'] !== null;
    $value = $filled ? $row['values'][$name] : null;
    $binary = $data['binary'][$name];
    $shown = $value === null ? '' : ($binary ? strtoupper(bin2hex($value)) : $value);
    $readonly = $column['generated'] !== '';
    // Kopia dostaje nowy numer, więc AUTO_INCREMENT zostaje puste.
    $skipped = $mode === 'copy' && $column['auto_increment'];
    $isNull = $filled ? $value === null : ($column['nullable'] && in_array($column['default_kind'], ['null', 'none'], true));
    $long = preg_match('/text|json|blob/', $column['type']) === 1 || strlen($shown) > 120 || str_contains($shown, "\n");
    $hint = match (true) {
        $readonly => 'Wyliczana przez bazę', $column['auto_increment'] => 'Nadawana automatycznie',
        in_array($column['default_kind'], ['value', 'expression'], true) => 'Domyślnie: ' . $column['default'], default => '',
    };
?>
    <div class="dbm-field" data-dbm-field="<?= $e($name) ?>"<?= $binary ? ' data-binary' : '' ?><?= $readonly ? ' data-readonly' : '' ?><?= $skipped ? ' data-skipped' : '' ?>
         data-text="<?= $column['collation'] !== '' && !$column['nullable'] && $column['default_kind'] === 'none' && !in_array($column['type'], ['enum', 'set'], true) ? '1' : '' ?>">
      <label for="<?= $e($id) ?>"><strong><?= $e($name) ?></strong><?= in_array($name, $data['key_columns'], true) ? $icon('key') : '' ?><code><?= $e(mb_strimwidth($column['full_type'], 0, 60, '…')) ?></code>
        <?= $column['comment'] !== '' ? '<small>' . $e($column['comment']) . '</small>' : '' ?></label>
      <select aria-label="Funkcja dla <?= $e($name) ?>" data-dbm-function<?= $readonly || $binary ? ' disabled' : '' ?>><option value="">bez funkcji</option><?php foreach ($data['functions'] as $function => $takesValue): ?><option value="<?= $function ?>"<?= $takesValue ? ' data-value' : '' ?>><?= $function ?></option><?php endforeach; ?></select>
      <div class="dbm-field-value">
<?php if (in_array($column['type'], ['enum', 'set'], true) && preg_match_all("/'((?:[^'\\\\]|\\\\.|'')*)'/", $column['length'], $matches)):
        $choices = array_map(static fn (string $choice): string => str_replace("''", "'", $choice), $matches[1]);
        $chosen = $column['type'] === 'set' ? explode(',', $shown) : [$shown]; ?>
        <select id="<?= $e($id) ?>" data-dbm-value<?= $column['type'] === 'set' ? ' multiple size="' . min(6, count($choices)) . '"' : '' ?>>
          <?= $column['type'] === 'enum' ? '<option value="">' . $e($hint) . '</option>' : '' ?><?php foreach ($choices as $choice): ?><option value="<?= $e($choice) ?>"<?= $filled && in_array($choice, $chosen, true) ? ' selected' : '' ?>><?= $e($choice) ?></option><?php endforeach; ?></select>
<?php elseif ($long): ?>
        <textarea id="<?= $e($id) ?>" rows="<?= min(16, max(3, substr_count($shown, "\n") + 2)) ?>" spellcheck="false" data-dbm-value<?= $readonly ? ' readonly' : '' ?> placeholder="<?= $e($binary ? 'zapis szesnastkowy' : $hint) ?>"><?= "\n" . $e($shown) ?></textarea>
<?php else: $suggestions = $data['suggestions'][$name] ?? []; ?>
        <input id="<?= $e($id) ?>" type="text" value="<?= $e($shown) ?>" autocomplete="off" data-dbm-value<?= $data['numeric'][$name] ? ' inputmode="decimal"' : '' ?><?= $readonly ? ' readonly' : '' ?>
               placeholder="<?= $e($binary ? 'zapis szesnastkowy' : $hint) ?>"<?= $suggestions !== [] ? ' list="' . $e($id) . '-list"' : '' ?>>
<?php if ($suggestions !== []): ?>
        <datalist id="<?= $e($id) ?>-list"><?php foreach ($suggestions as $item): ?><option value="<?= $e($item['value']) ?>"><?= $e($item['label']) ?></option><?php endforeach; ?></datalist>
<?php endif; endif; ?>
      </div>
      <label class="dbm-check"><?php if ($column['nullable'] && !$readonly): ?><input type="checkbox" data-dbm-null<?= $isNull ? ' checked' : '' ?>>NULL<?php endif; ?></label>
    </div>
<?php endforeach; ?>
  </fieldset>
<?php endforeach; ?>
  <div class="dbm-actions">
    <button type="submit" class="dbm-button is-primary"><?= $icon('save') ?><span><?= $mode === 'edit' ? 'Zapisz zmiany' : 'Dodaj' ?></span></button>
    <button type="button" class="dbm-button" data-dbm-preview><?= $icon('code') ?><span>Podgląd SQL</span></button>
<?php if ($mode !== 'edit'): ?>
    <label>Potem <select name="then"><option value="">wróć do tabeli</option><option value="again">dodaj następny wiersz</option></select></label>
<?php endif; ?>
    <a class="dbm-button is-quiet" href="<?= $url('browse', $database, $table) ?>"><span>Anuluj</span></a>
  </div>
</form>
