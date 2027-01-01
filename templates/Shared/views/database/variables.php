<?php /** Zmienne serwera, tylko do odczytu. */ ?>
<form class="dbm-toolbar" method="get" action="<?= $e($model['base']) ?>"><input type="hidden" name="view" value="variables">
  <label class="dbm-filter"><?= $icon('search') ?><input type="search" name="q" value="<?= $e($data['search']) ?>" placeholder="Szukaj zmiennej" aria-label="Szukaj zmiennej"></label>
  <button type="submit" class="dbm-button"><span>Szukaj</span></button><span class="dbm-muted"><?= $number(count($data['variables'])) ?> zmiennych, tylko do odczytu</span></form>
<div class="dbm-grid-scroll"><table class="dbm-grid" data-sortable="false"><thead><tr><th>Zmienna</th><th>Wartość</th></tr></thead><tbody>
<?php foreach ($data['variables'] as $name => $value): ?><tr><td><code><?= $e($name) ?></code></td><td class="is-wrap"><?= $e($value) ?></td></tr><?php endforeach; ?></tbody></table></div>
