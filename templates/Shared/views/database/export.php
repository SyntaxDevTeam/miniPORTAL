<?php
/** Eksport tabeli albo wybranych tabel bazy. */
$single = $table !== '';
$chosen = $data['selected'];
?>
<form class="dbm-card" data-dbm-export>
  <h2><?= $single ? 'Eksport tabeli „' . $e($table) . '”' : 'Eksport bazy „' . $e($database) . '”' ?></h2>
  <div class="dbm-form">
    <label><span>Format</span><select name="format"><option value="sql">SQL</option><?= $single ? '<option value="csv">CSV (arkusz)</option>' : '' ?><option value="json">JSON</option></select></label>
  </div>
<?php if (!$single): ?>
  <fieldset class="dbm-picker" data-dbm-picker><legend><span>Tabele</span><label class="dbm-check"><input type="checkbox" data-dbm-pick-all>wszystkie</label></legend>
    <div><?php foreach ($data['tables'] as $row): ?><label class="dbm-check"><input type="checkbox" value="<?= $e($row['name']) ?>"<?= $chosen === [] || in_array($row['name'], $chosen, true) ? ' checked' : '' ?>><span><?= $e($row['name']) ?><?= $row['view'] ? ' (widok)' : '' ?></span></label><?php endforeach; ?></div></fieldset>
<?php endif; ?>
  <fieldset class="dbm-options" data-dbm-for="sql"><legend>Plik SQL</legend>
    <label>Zawartość <select name="content"><option value="both">struktura i dane</option><option value="structure">tylko struktura</option><option value="data">tylko dane</option></select></label>
    <label class="dbm-check"><input type="checkbox" name="drop" checked>Dodaj DROP, żeby zastąpić istniejące tabele</label>
    <label class="dbm-check"><input type="checkbox" name="if_not_exists">CREATE TABLE IF NOT EXISTS</label>
<?php if ($data['programs']): ?>
    <label class="dbm-check"><input type="checkbox" name="programs"<?= $single ? '' : ' checked' ?>>Dołącz wyzwalacze, procedury i zdarzenia</label>
<?php endif; ?>
  </fieldset>
  <fieldset class="dbm-options" data-dbm-for="csv" hidden><legend>Plik CSV</legend>
    <label>Separator <select name="delimiter"><option value=";">średnik</option><option value=",">przecinek</option><option value="tab">tabulator</option><option value="|">|</option></select></label>
    <label>NULL zapisz jako <input name="null" value="NULL" size="8"></label>
    <label class="dbm-check"><input type="checkbox" name="header" checked>Nazwy kolumn w pierwszym wierszu</label>
    <label class="dbm-check"><input type="checkbox" name="safe" checked>Zabezpiecz formuły arkusza</label>
    <p class="dbm-muted">Zabezpieczenie dodaje apostrof przed tekstem zaczynającym się od =, +, - lub @. Wyłącz je, jeśli plik wróci do bazy.</p>
  </fieldset>
  <label class="dbm-check"><input type="checkbox" name="gzip">Skompresuj (.gz)</label>
  <div class="dbm-actions"><button type="submit" class="dbm-button is-primary"><?= $icon('download') ?><span>Pobierz plik</span></button><span class="dbm-muted">Plik zawiera wszystkie wiersze, bez skracania wartości.</span></div>
</form>
