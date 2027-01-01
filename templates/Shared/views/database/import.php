<?php
/** Import pliku SQL, CSV albo JSON. */
$single = $table !== '';
?>
<form class="dbm-card" data-dbm-import enctype="multipart/form-data" data-limit="<?= (int) $data['limit'] ?>">
  <h2>Import do <?= $single ? 'tabeli „' . $e($table) . '”' : ($database === '' ? 'serwera' : 'bazy „' . $e($database) . '”') ?></h2>
  <label class="dbm-drop"><?= $icon('upload') ?><strong data-dbm-file-name>Wybierz plik lub upuść go tutaj</strong>
    <span class="dbm-muted">SQL<?= $single ? ', CSV lub JSON' : '' ?>, także .gz<?= $data['zip'] ? ' i .zip' : '' ?>. Limit serwera: <?= $data['limit'] > 0 ? $size($data['limit']) : 'brak' ?>.</span>
    <input type="file" name="file" required accept=".sql,.gz,<?= $data['zip'] ? '.zip,' : '' ?><?= $single ? '.csv,.txt,.json' : '' ?>"></label>
  <div class="dbm-form"><label><span>Format</span><select name="format"><option value="sql">SQL</option><?= $single ? '<option value="csv">CSV</option><option value="json">JSON</option>' : '' ?></select></label></div>
  <fieldset class="dbm-options" data-dbm-for="sql"><legend>Plik SQL</legend>
    <label class="dbm-check"><input type="checkbox" name="ignore_foreign_keys" value="1">Nie sprawdzaj kluczy obcych podczas importu</label>
    <label class="dbm-check"><input type="checkbox" name="continue" value="1">Kontynuuj mimo błędów</label>
    <p class="dbm-muted">Instrukcje wykonują się od razu i nie da się ich cofnąć jako całości. Przed importem do używanej bazy zrób eksport.</p>
  </fieldset>
<?php if ($single): ?>
  <fieldset class="dbm-options" data-dbm-for="csv json" hidden><legend>Wiersze</legend>
    <label>Gdy klucz już istnieje <select name="mode"><option value="insert">przerwij import</option><option value="ignore">pomiń wiersz</option><option value="replace">zastąp wiersz</option></select></label>
    <label>NULL zapisany jako <input name="null" value="NULL" size="8"></label>
    <label class="dbm-check"><input type="checkbox" name="empty_null" value="1">Puste pola zapisz jako NULL</label>
    <p class="dbm-muted">Błąd w dowolnym wierszu cofa cały import.</p>
  </fieldset>
  <fieldset class="dbm-options" data-dbm-for="csv" hidden><legend>Plik CSV</legend>
    <label>Separator <select name="delimiter"><option value=";">średnik</option><option value=",">przecinek</option><option value="tab">tabulator</option><option value="|">|</option></select></label>
    <label>Kodowanie <select name="charset"><option value="">UTF-8</option><option>Windows-1250</option><option>ISO-8859-2</option></select></label>
    <label class="dbm-check"><input type="checkbox" name="header" value="1" checked>Nazwy kolumn w pierwszym wierszu</label>
  </fieldset>
<?php endif; ?>
  <div class="dbm-actions"><button type="submit" class="dbm-button is-primary"><?= $icon('upload') ?><span>Importuj</span></button></div>
</form>
