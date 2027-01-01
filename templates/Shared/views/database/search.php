<?php
/** Wyszukiwanie w kolumnach tabeli albo w całej bazie. */
if ($table !== ''):
    $current = [];
    foreach ($data['filters'] as $filter) {
        $current[$filter['column']] = $filter;
    }
?>
<form class="dbm-card" data-dbm-search action="<?= $url('browse', $database, $table) ?>">
  <h2>Szukaj w tabeli „<?= $e($table) ?>”</h2>
  <div class="dbm-form"><label class="is-wide"><span>Tekst w dowolnej kolumnie</span><input type="search" data-column="*" value="<?= $e($current['*']['value'] ?? '') ?>" autocomplete="off"></label></div>
  <div class="dbm-grid-scroll"><table class="dbm-grid" data-sortable="false"><thead><tr><th>Kolumna</th><th>Typ</th><th>Warunek</th><th>Wartość</th></tr></thead><tbody>
<?php foreach ($data['columns'] as $name => $column): $filter = $current[$name] ?? null; ?>
    <tr data-dbm-condition="<?= $e($name) ?>"><td><strong><?= $e($name) ?></strong></td><td class="is-wrap"><code><?= $e($column['full_type']) ?></code></td>
      <td><select aria-label="Warunek dla <?= $e($name) ?>"><?= $options($data['operators'], $filter['operator'] ?? 'contains', true) ?></select></td>
      <td><input type="text" aria-label="Wartość dla <?= $e($name) ?>" value="<?= $e($filter['value'] ?? '') ?>" autocomplete="off"></td></tr>
<?php endforeach; ?>
  </tbody></table></div>
  <div class="dbm-actions">
    <label>Pokaż wiersze spełniające <select name="match"><option value="">wszystkie warunki</option><option value="any">dowolny warunek</option></select></label>
    <label>Sortuj <select name="sort"><option value="">bez sortowania</option><?= $options(array_keys($data['columns']), '') ?></select></label>
    <select name="dir" aria-label="Kierunek sortowania"><option value="asc">rosnąco</option><option value="desc">malejąco</option></select>
    <button type="submit" class="dbm-button is-primary"><?= $icon('search') ?><span>Szukaj</span></button>
  </div>
</form>
<?php else: ?>
<form class="dbm-card" data-dbm-search-database action="<?= $url('search', $database) ?>">
  <h2>Szukaj w bazie „<?= $e($database) ?>”</h2>
  <div class="dbm-form"><label class="is-wide"><span>Szukany tekst</span><input type="search" name="q" value="<?= $e($data['term']) ?>" required autocomplete="off"></label></div>
  <fieldset class="dbm-picker" data-dbm-picker><legend><span>Tabele</span><label class="dbm-check"><input type="checkbox" data-dbm-pick-all>wszystkie</label></legend>
    <div><?php foreach ($data['tables'] as $name): ?><label class="dbm-check"><input type="checkbox" value="<?= $e($name) ?>"<?= in_array($name, $data['selected'], true) ? ' checked' : '' ?>><span><?= $e($name) ?></span></label><?php endforeach; ?></div></fieldset>
  <div class="dbm-actions"><button type="submit" class="dbm-button is-primary"><?= $icon('search') ?><span>Szukaj</span></button></div>
</form>
<?php if ($data['term'] !== ''): $found = array_filter($data['results'], static fn (array $row): bool => $row['count'] > 0); ?>
<section class="dbm-card"><h2>Wyniki dla „<?= $e($data['term']) ?>”</h2>
<?php if ($found === []): ?><p class="dbm-muted">Nie znaleziono tekstu w <?= count($data['results']) ?> tabelach.</p><?php else: ?>
  <ul class="dbm-relations"><?php foreach ($found as $row): ?><li><div><a href="<?= $e($row['href']) ?>"><strong><?= $e($row['table']) ?></strong></a></div><span><?= $number($row['count']) ?> pasujących wierszy</span></li><?php endforeach; ?></ul>
<?php endif; ?>
</section>
<?php endif; endif; ?>
