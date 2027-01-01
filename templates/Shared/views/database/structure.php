<?php
/** Struktura bazy (lista tabel) albo jednej tabeli. */
if ($table !== '') {
    require __DIR__ . '/table-structure.php';
    return;
}
?>
<?php if ($data['tables'] === []): ?>
<div class="dbm-notice"><?= $icon('info') ?><p>Ta baza nie ma jeszcze tabel.</p></div>
<?php else: ?>
<form data-dbm-bulk="tables">
  <div class="dbm-toolbar"><label class="dbm-filter"><?= $icon('search') ?><input type="search" placeholder="Filtruj listę" aria-label="Filtruj listę tabel" data-dbm-filter-rows></label>
    <span class="dbm-muted"><?= $number(count($data['tables'])) ?> tabel i widoków · <?= $size($data['total_size']) ?></span></div>
  <div class="dbm-grid-scroll">
    <table class="dbm-grid" data-sortable="false">
      <thead><tr><th class="is-check"><input type="checkbox" aria-label="Zaznacz wszystkie" data-dbm-check-all></th><th>Tabela</th><th>Akcje</th><th class="is-number">Wiersze</th>
        <th>Typ</th><th>Porównywanie napisów</th><th class="is-number">Rozmiar</th><th class="is-number">Nadmiar</th><th>Komentarz</th></tr></thead>
      <tbody>
<?php foreach ($data['tables'] as $row): $name = $row['name']; ?>
        <tr>
          <td class="is-check"><input type="checkbox" value="<?= $e($name) ?>" aria-label="Zaznacz <?= $e($name) ?>" data-dbm-check></td>
          <td><a href="<?= $url('browse', $database, $name) ?>"><?= $icon($row['view'] ? 'eye' : 'table') ?><strong><?= $e($name) ?></strong></a></td>
          <td class="dbm-row-actions">
            <a class="dbm-tool" href="<?= $url('browse', $database, $name) ?>" title="Przeglądaj" aria-label="Przeglądaj <?= $e($name) ?>"><?= $icon('list') ?></a>
            <a class="dbm-tool" href="<?= $url('structure', $database, $name) ?>" title="Struktura" aria-label="Struktura <?= $e($name) ?>"><?= $icon('tool') ?></a>
            <a class="dbm-tool" href="<?= $url('search', $database, $name) ?>" title="Szukaj" aria-label="Szukaj w <?= $e($name) ?>"><?= $icon('search') ?></a>
<?php if ($manage && !$row['view']): ?>
            <a class="dbm-tool" href="<?= $url('rows', $database, $name) ?>" title="Wstaw" aria-label="Wstaw wiersz do <?= $e($name) ?>"><?= $icon('plus') ?></a>
<?php endif; if ($manage): ?>
            <button type="button" class="dbm-tool is-danger" title="Usuń" aria-label="Usuń <?= $e($name) ?>" data-dbm-action="<?= $json(['action' => 'tables.run', 'operation' => 'drop', 'tables' => [$name]]) ?>"><?= $icon('trash') ?></button>
<?php endif; ?>
          </td>
          <td class="is-number"><?= $row['view'] ? '–' : ($row['estimated'] ? '~' : '') . $number($row['rows']) ?></td>
          <td><?= $row['view'] ? 'Widok' : $e($row['engine']) ?></td><td><?= $e($row['collation']) ?></td>
          <td class="is-number"><?= $row['view'] ? '–' : $size($row['size']) ?></td><td class="is-number"><?= $row['overhead'] > 0 ? $size($row['overhead']) : '–' ?></td>
          <td class="is-wrap"><?= $e($row['comment']) ?></td>
        </tr>
<?php endforeach; ?>
      </tbody>
      <tfoot><tr><th></th><th>Razem: <?= $number(count($data['tables'])) ?></th><th></th><th class="is-number">~<?= $number($data['total_rows']) ?></th><th></th><th></th>
        <th class="is-number"><?= $size($data['total_size']) ?></th><th class="is-number"><?= $size($data['total_overhead']) ?></th><th></th></tr></tfoot>
    </table>
  </div>
  <div class="dbm-selection" data-dbm-selection>
    <span data-dbm-selected>Zaznaczone: 0</span>
    <button type="button" class="dbm-button" data-dbm-export-selected disabled><?= $icon('download') ?><span>Eksport</span></button>
<?php if ($manage): ?>
    <select aria-label="Operacja na zaznaczonych" data-dbm-operation>
      <option value="optimize">Optymalizuj</option><option value="analyze">Analizuj</option><option value="check">Sprawdź</option><option value="repair">Napraw</option>
      <option value="truncate">Opróżnij</option><option value="drop">Usuń</option>
    </select>
    <label class="dbm-check"><input type="checkbox" data-dbm-ignore-keys>Pomiń klucze obce</label>
    <button type="button" class="dbm-button is-primary" data-dbm-run-tables disabled><?= $icon('play') ?><span>Wykonaj</span></button>
<?php endif; ?>
  </div>
</form>
<?php endif; ?>
<?php if ($manage): ?>
<form class="dbm-card dbm-inline" method="get" action="<?= $e($model['base']) ?>">
  <h2>Nowa tabela</h2>
  <input type="hidden" name="view" value="create"><input type="hidden" name="db" value="<?= $e($database) ?>">
  <label><span>Nazwa</span><input name="name" maxlength="64" required autocomplete="off"></label>
  <label class="is-short"><span>Kolumny</span><input name="count" type="number" min="1" max="50" value="4"></label>
  <button type="submit" class="dbm-button is-primary"><?= $icon('plus') ?><span>Dalej</span></button>
  <a class="dbm-button" href="<?= $url('sql', $database, '', ['define' => 'view']) ?>"><?= $icon('eye') ?><span>Nowy widok</span></a>
</form>
<?php endif; ?>
