<?php
/** Operacje na tabeli albo bazie. */
$info = $data['info'];
if ($info !== null):
?>
<div class="dbm-columns is-flow">
<?php if (!$info['view']): ?>
  <form class="dbm-card" data-dbm-form="table.options">
    <h2>Opcje tabeli</h2>
    <div class="dbm-form">
      <label><span>Silnik</span><select name="options[engine]"><?= $options($data['engines'], $info['engine']) ?></select></label>
      <label><span>Porównywanie napisów</span><select name="options[collation]"><?= $collations($data['collations'], $info['collation'], 'Bez zmian') ?></select></label>
      <label><span>AUTO_INCREMENT</span><input name="options[auto_increment]" value="<?= $e($info['auto_increment']) ?>" inputmode="numeric"></label>
      <label><span>Format wierszy</span><select name="options[row_format]"><?= $options(['DEFAULT', 'DYNAMIC', 'COMPACT', 'COMPRESSED', 'REDUNDANT'], strtoupper($info['row_format'])) ?></select></label>
      <label class="is-wide"><span>Komentarz</span><input name="options[comment]" value="<?= $e($info['comment']) ?>" maxlength="2048"></label>
    </div>
    <label class="dbm-check"><input type="checkbox" name="options[convert]">Zmień kodowanie także w istniejących kolumnach</label>
    <div class="dbm-actions"><button type="submit" class="dbm-button is-primary"><?= $icon('save') ?><span>Zapisz</span></button>
      <button type="button" class="dbm-button" data-dbm-preview><?= $icon('code') ?><span>Podgląd SQL</span></button></div>
  </form>
<?php endif; ?>
<?php foreach ($info['view'] ? ['table.move' => 'Zmień nazwę'] : ['table.move' => 'Zmień nazwę lub przenieś', 'table.copy' => 'Skopiuj tabelę'] as $name => $title): ?>
  <form class="dbm-card" data-dbm-form="<?= $name ?>">
    <h2><?= $title ?></h2>
    <div class="dbm-form">
      <label><span>Baza</span><select name="target_db"><?= $options($info['view'] ? [$database] : $model['databases'], $database) ?></select></label>
      <label><span>Nowa nazwa</span><input name="target" value="<?= $e($name === 'table.copy' ? $table . '_kopia' : $table) ?>" maxlength="64" required autocomplete="off"></label>
    </div>
    <?= $name === 'table.copy' ? '<label class="dbm-check"><input type="checkbox" name="data" checked>Skopiuj także dane</label>' : '' ?>
    <div class="dbm-actions"><button type="submit" class="dbm-button is-primary"><?= $icon($name === 'table.copy' ? 'copy' : 'edit') ?><span><?= $name === 'table.copy' ? 'Kopiuj' : 'Zmień' ?></span></button>
      <button type="button" class="dbm-button" data-dbm-preview><?= $icon('code') ?><span>Podgląd SQL</span></button></div>
  </form>
<?php endforeach; ?>
<?php if (!$info['view']): ?>
  <section class="dbm-card">
    <h2>Konserwacja</h2>
    <dl class="dbm-facts"><div><dt>Dane</dt><dd><?= $size($info['data_size']) ?></dd></div><div><dt>Indeksy</dt><dd><?= $size($info['index_size']) ?></dd></div><div><dt>Nadmiar</dt><dd><?= $size($info['overhead']) ?></dd></div>
      <div><dt>Utworzona</dt><dd><?= $e($info['created'] ?: '–') ?></dd></div><div><dt>Zmieniona</dt><dd><?= $e($info['updated'] ?: '–') ?></dd></div></dl>
    <div class="dbm-actions"><?php foreach (['optimize' => 'Optymalizuj', 'analyze' => 'Analizuj', 'check' => 'Sprawdź', 'repair' => 'Napraw'] as $operation => $label): ?>
      <?= $action(['action' => 'tables.run', 'operation' => $operation, 'tables' => [$table]], $label, 'tool') ?><?php endforeach; ?></div>
  </section>
<?php endif; ?>
  <section class="dbm-card is-danger">
    <h2>Usuwanie</h2>
    <p class="dbm-muted">Tych operacji nie da się cofnąć. Przed wykonaniem zobaczysz dokładny SQL.</p>
    <div class="dbm-actions"><?= $info['view'] ? '' : $action(['action' => 'tables.run', 'operation' => 'truncate', 'tables' => [$table]], 'Opróżnij tabelę', 'eraser', 'is-danger') ?>
      <?= $action(['action' => 'tables.run', 'operation' => 'drop', 'tables' => [$table]], $info['view'] ? 'Usuń widok' : 'Usuń tabelę', 'trash', 'is-danger') ?></div>
  </section>
</div>
<?php else: ?>
<div class="dbm-columns is-flow">
  <form class="dbm-card" data-dbm-form="database.options">
    <h2>Domyślne kodowanie nowych tabel</h2>
    <div class="dbm-form"><label class="is-wide"><span>Porównywanie napisów</span><select name="collation" required><?= $collations($data['collations'], $data['collation'], '') ?></select></label></div>
    <div class="dbm-actions"><button type="submit" class="dbm-button is-primary"><?= $icon('save') ?><span>Zapisz</span></button></div>
  </form>
  <section class="dbm-card is-danger">
    <h2>Usuwanie bazy</h2>
<?php if ($data['droppable']): ?>
    <p class="dbm-muted">Usuwa wszystkie tabele i dane bazy „<?= $e($database) ?>”.</p>
    <div class="dbm-actions"><?= $action(['action' => 'database.drop'], 'Usuń bazę', 'trash', 'is-danger') ?></div>
<?php else: ?>
    <p class="dbm-muted">Tej bazy używa portal, więc nie można usunąć jej w całości.</p>
<?php endif; ?>
  </section>
</div>
<?php endif; ?>
