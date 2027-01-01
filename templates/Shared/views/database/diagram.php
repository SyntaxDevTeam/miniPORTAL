<?php /** Diagram relacji. Układ i linie rysuje database-diagram.js. */ ?>
<?php if ($data['tables'] === []): ?><div class="dbm-notice"><?= $icon('info') ?><p>Ta baza nie ma jeszcze tabel.</p></div><?php else: ?>
<div class="dbm-toolbar"><button type="button" class="dbm-button" data-dbm-diagram-reset><?= $icon('refresh') ?><span>Ułóż od nowa</span></button>
  <label class="dbm-check"><input type="checkbox" data-dbm-diagram-keys>Tylko klucze</label><label class="dbm-check"><input type="checkbox" data-dbm-diagram-related>Tylko powiązane tabele</label>
  <span class="dbm-muted"><?= $number(count($data['tables'])) ?> tabel, <?= $number(count($data['relations'])) ?> relacji. Przeciągnij tabelę, aby zmienić układ.</span></div>
<div class="dbm-diagram" data-dbm-diagram tabindex="0" aria-label="Diagram relacji">
  <div class="dbm-diagram-canvas"><svg aria-hidden="true"></svg>
<?php foreach ($data['tables'] as $name => $columns): ?>
    <article data-dbm-node="<?= $e($name) ?>"><h3><a href="<?= $url('structure', $database, (string) $name) ?>"><?= $e($name) ?></a></h3><ul>
<?php foreach ($columns as $column): ?><li data-column="<?= $e($column['name']) ?>"<?= $column['key'] !== '' ? ' class="is-key"' : '' ?>><?= $column['key'] === 'PRI' ? $icon('key') : '' ?><span><?= $e($column['name']) ?></span><small><?= $e(mb_strimwidth($column['type'], 0, 22, '…')) ?></small></li><?php endforeach; ?></ul></article>
<?php endforeach; ?>
  </div>
</div>
<ul class="visually-hidden"><?php foreach ($data['relations'] as $key): ?><li><?= $e($key['table'] . ' (' . implode(', ', $key['columns']) . ') wskazuje na ' . $key['ref_table'] . ' (' . implode(', ', $key['ref_columns']) . ')') ?></li><?php endforeach; ?></ul>
<script type="application/json" data-dbm-relations><?= json_encode($data['relations'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<?php endif; ?>
