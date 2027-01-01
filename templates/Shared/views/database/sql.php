<?php /** Edytor SQL. Wyniki rysuje database-sql.js. */ ?>
<div class="dbm-sql-layout<?= $data['columns'] !== [] ? ' has-columns' : '' ?>">
  <form class="dbm-card dbm-sql" data-dbm-sql="page">
    <h2>Zapytanie do <?= $database === '' ? 'serwera' : 'bazy „' . $e($database) . '”' ?></h2>
    <textarea name="sql" rows="10" aria-label="Zapytanie SQL" spellcheck="false"><?= "\n" . $e($data['sql']) ?></textarea>
    <div class="dbm-actions">
      <button type="submit" class="dbm-button is-primary"><?= $icon('play') ?><span>Wykonaj</span></button>
      <button type="button" class="dbm-button" data-dbm-explain><?= $icon('info') ?><span>Wyjaśnij</span></button>
      <button type="button" class="dbm-button is-quiet" data-dbm-clear><?= $icon('eraser') ?><span>Wyczyść</span></button>
      <label>Pokaż do <select name="limit"><option>100</option><option>500</option><option>1000</option><option>5000</option></select> wierszy</label>
      <small>Ctrl+Enter wykonuje, Ctrl+spacja podpowiada nazwy.</small>
    </div>
    <div class="dbm-inline is-tight">
      <label><span>Zapisane zapytania</span><select data-dbm-saved><option value="">wybierz</option></select></label>
      <button type="button" class="dbm-button is-quiet is-danger" data-dbm-delete-query hidden><?= $icon('trash') ?><span>Usuń</span></button>
      <label><span>Zapisz jako</span><input maxlength="120" autocomplete="off" data-dbm-query-name></label>
      <button type="button" class="dbm-button" data-dbm-save-query><?= $icon('star') ?><span>Zapisz</span></button>
    </div>
  </form>
<?php if ($data['columns'] !== []): ?>
  <aside class="dbm-card dbm-insert"><h2>Kolumny</h2><ul><?php foreach ($data['columns'] as $name): ?><li><button type="button" data-dbm-insert="`<?= $e(str_replace('`', '``', $name)) ?>`"><?= $icon('column') ?><?= $e($name) ?></button></li><?php endforeach; ?></ul></aside>
<?php endif; ?>
</div>
<div class="dbm-results" data-dbm-results aria-live="polite"></div>
