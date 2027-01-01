<?php
/** Rama Managera SQL: drzewo baz, ścieżka, karty, widok i konsola. */
$tree = $model['tables'];
?>
<div class="dbm" data-dbm data-base="<?= $e($model['base']) ?>" data-csrf="<?= $e($model['csrf']) ?>" data-db="<?= $e($database) ?>"
     data-table="<?= $e($table) ?>" data-manage="<?= $manage ? '1' : '' ?>" data-sprite="<?= $sprite ?>">
<?php if ($model['databases'] !== []): ?>
  <aside class="dbm-tree" id="dbm-tree" aria-label="Bazy i tabele" data-dbm-tree>
    <div class="dbm-tree-search">
      <?= $icon('search') ?>
      <input type="search" placeholder="Filtruj tabele" aria-label="Filtruj tabele" autocomplete="off" data-dbm-tree-filter>
    </div>
    <div class="dbm-tree-scroll">
<?php foreach ($model['databases'] as $name): $open = $name === $model['open_database']; ?>
      <details class="dbm-tree-db" data-dbm-tree-db="<?= $e($name) ?>"<?= $open ? ' open' : '' ?><?= isset($tree[$name]) ? ' data-loaded' : '' ?>>
        <summary><?= $icon('chevron') ?><?= $icon('database') ?><a href="<?= $url('structure', $name) ?>"<?= $name === $database && $table === '' ? ' aria-current="page"' : '' ?>><?= $e($name) ?></a></summary>
        <ul>
<?php foreach ($tree[$name] ?? [] as $item): ?>
          <li data-dbm-tree-table="<?= $e($item['name']) ?>"<?= $item['name'] === $table ? ' class="is-current"' : '' ?>>
            <button type="button" class="dbm-tree-toggle" aria-expanded="false" aria-label="Kolumny <?= $e($item['name']) ?>"><?= $icon('chevron') ?></button>
            <a class="dbm-tree-structure" href="<?= $url('structure', $name, $item['name']) ?>" title="Struktura" aria-label="Struktura <?= $e($item['name']) ?>"><?= $icon($item['view'] ? 'eye' : 'table') ?></a>
            <a href="<?= $url('browse', $name, $item['name']) ?>" title="<?= $e($item['name']) ?>"<?= $item['name'] === $table && $name === $database ? ' aria-current="page"' : '' ?>><?= $e($item['name']) ?></a>
          </li>
<?php endforeach; ?>
        </ul>
<?php if ($manage): ?>
        <a class="dbm-tree-new" href="<?= $url('create', $name) ?>"><?= $icon('plus') ?>Nowa tabela</a>
<?php endif; ?>
      </details>
<?php endforeach; ?>
      <p class="dbm-empty" data-dbm-tree-empty hidden>Brak pasujących tabel.</p>
    </div>
  </aside>
<?php endif; ?>
  <div class="dbm-main">
<?php if ($model['crumbs'] !== []): ?>
    <div class="dbm-bar">
      <button type="button" class="dbm-tool" data-dbm-tree-toggle aria-controls="dbm-tree" aria-expanded="true" title="Pokaż lub ukryj listę tabel" aria-label="Pokaż lub ukryj listę tabel"><?= $icon('panel') ?></button>
      <nav class="dbm-crumbs" aria-label="Położenie">
<?php foreach ($model['crumbs'] as $index => $crumb): ?>
        <?= $index > 0 ? $icon('chevron') : '' ?>
        <?php if ($crumb['href'] !== ''): ?><a href="<?= $e($crumb['href']) ?>"><?= $icon($crumb['icon']) ?><span><?= $e($crumb['label']) ?></span></a>
        <?php else: ?><span><?= $icon($crumb['icon']) ?><span><?= $e($crumb['label']) ?></span></span><?php endif; ?>
<?php endforeach; ?>
      </nav>
      <a class="dbm-version" href="<?= $e($model['history_url']) ?>"><?= $icon('clock') ?><span>Historia operacji</span></a>
    </div>
    <nav class="dbm-tabs" aria-label="Widoki">
<?php foreach ($model['tabs'] as $tab): ?>
      <a href="<?= $e($tab['href']) ?>"<?= $tab['active'] ? ' aria-current="page"' : '' ?>><?= $icon($tab['icon']) ?><span><?= $e($tab['label']) ?></span></a>
<?php endforeach; ?>
    </nav>
<?php endif; ?>
    <div data-dbm-messages aria-live="polite"></div>
    <div class="dbm-view dbm-view-<?= $e($model['view']) ?>">
<?php require $view; ?>
    </div>
  </div>
<?php if ($manage): ?>
  <section class="dbm-console" data-dbm-console aria-label="Konsola SQL">
    <div class="dbm-console-bar">
      <button type="button" class="dbm-console-title" data-dbm-console-toggle aria-expanded="false"><?= $icon('terminal') ?>Konsola SQL</button>
      <div class="dbm-console-tabs" role="tablist" hidden>
        <button type="button" role="tab" data-dbm-console-tab="editor" aria-selected="true">Zapytanie</button>
        <button type="button" role="tab" data-dbm-console-tab="recent" aria-selected="false">Ostatnie</button>
        <button type="button" role="tab" data-dbm-console-tab="saved" aria-selected="false">Zapisane</button>
      </div>
    </div>
    <div class="dbm-console-body" hidden>
      <div data-dbm-console-panel="editor">
        <form class="dbm-sql" data-dbm-sql="console"><textarea name="sql" rows="4" aria-label="Zapytanie SQL" spellcheck="false"></textarea>
          <div class="dbm-actions"><button type="submit" class="dbm-button is-primary"><?= $icon('play') ?><span>Wykonaj</span></button><small>Ctrl+Enter wykonuje, Ctrl+spacja podpowiada nazwy.</small></div>
        </form>
        <div class="dbm-results" data-dbm-results aria-live="polite"></div>
      </div>
      <div class="dbm-queries" data-dbm-console-panel="recent" hidden></div>
      <div class="dbm-queries" data-dbm-console-panel="saved" hidden></div>
    </div>
  </section>
<?php endif; ?>
  <dialog class="dbm-dialog" data-dbm-dialog aria-labelledby="dbm-dialog-title">
    <form method="dialog">
      <h2 id="dbm-dialog-title"></h2>
      <div data-dbm-dialog-body></div>
      <pre class="dbm-code" data-dbm-dialog-sql hidden></pre>
      <div class="dbm-actions"><button class="dbm-button" value="cancel">Anuluj</button><button class="dbm-button is-primary" value="ok" data-dbm-dialog-ok></button></div>
    </form>
  </dialog>
<?php if ($manage): ?>
  <script type="application/json" data-dbm-queries><?= json_encode(['saved' => $model['saved'], 'recent' => $model['recent']],
      JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE) ?></script>
<?php endif; ?>
</div>
