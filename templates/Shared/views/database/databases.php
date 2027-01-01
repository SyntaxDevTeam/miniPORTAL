<?php /** Lista baz widocznych dla konta portalu. */ ?>
<form class="dbm-card dbm-inline" data-dbm-form="database.create">
  <h2>Nowa baza danych</h2>
  <label><span>Nazwa</span><input name="name" maxlength="64" required autocomplete="off"></label>
  <label><span>Porównywanie napisów</span><select name="collation"><?= $collations($data['collations'], 'utf8mb4_general_ci', 'Domyślne serwera') ?></select></label>
  <button type="submit" class="dbm-button is-primary"><?= $icon('plus') ?><span>Utwórz</span></button>
</form>
<div class="dbm-grid-scroll">
  <table class="dbm-grid" data-sortable="false">
    <thead><tr><th>Baza danych</th><th>Porównywanie napisów</th><th class="is-number">Tabele</th><th class="is-number">Rozmiar</th><th class="dbm-row-actions">Akcje</th></tr></thead>
    <tbody>
<?php foreach ($data['databases'] as $row): ?>
      <tr>
        <td><a href="<?= $url('structure', $row['name']) ?>"><strong><?= $e($row['name']) ?></strong></a>
          <?= $row['name'] === $model['home'] ? '<span class="dbm-tag">baza portalu</span>' : ($row['system'] ? '<span class="dbm-tag">systemowa</span>' : '') ?></td>
        <td><?= $e($row['collation']) ?></td><td class="is-number"><?= $number($row['tables']) ?></td><td class="is-number"><?= $size($row['size']) ?></td>
        <td class="dbm-row-actions"><a class="dbm-button is-quiet" href="<?= $url('export', $row['name']) ?>"><?= $icon('download') ?><span>Eksport</span></a>
          <?= $row['name'] === $model['home'] || $row['system'] ? '' : $action(['action' => 'database.drop', 'db' => $row['name']], 'Usuń', 'trash', 'is-quiet is-danger') ?></td>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table>
</div>
