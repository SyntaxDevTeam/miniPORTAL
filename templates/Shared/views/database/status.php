<?php
/** Stan serwera bazy. */
$days = intdiv($data['uptime'], 86400);
$uptime = ($days > 0 ? $days . ' dni ' : '') . gmdate('G \g\o\d\z. i \m\i\n.', $data['uptime'] % 86400);
$seconds = max(1, $data['uptime']);
$most = max([1, ...array_values($data['commands'])]);
?>
<dl class="dbm-facts dbm-card">
  <div><dt>Wersja</dt><dd><?= $e($model['server']) ?></dd></div><div><dt>Czas pracy</dt><dd><?= $e($uptime) ?></dd></div>
  <div><dt>Zapytania</dt><dd><?= $number($data['queries']) ?> <small><?= $e(number_format($data['queries'] / $seconds, 1, ',', ' ')) ?> na sekundę</small></dd></div>
  <div><dt>Połączenia teraz</dt><dd><?= $number($data['open']) ?> <small>najwięcej <?= $number($data['max_used']) ?>, limit <?= $number($data['max_connections']) ?></small></dd></div>
  <div><dt>Wolne zapytania</dt><dd><?= $number($data['slow']) ?></dd></div><div><dt>Nieudane połączenia</dt><dd><?= $number($data['aborted']) ?></dd></div>
  <div><dt>Odebrano</dt><dd><?= $size($data['received']) ?></dd></div><div><dt>Wysłano</dt><dd><?= $size($data['sent']) ?></dd></div>
  <?php if ($data['buffer_hits'] !== null): ?><div><dt>Odczyty z pamięci InnoDB</dt><dd><?= $e(number_format($data['buffer_hits'], 2, ',', ' ')) ?>%</dd></div><?php endif; ?>
</dl>
<section class="dbm-card"><h2>Najczęstsze instrukcje od startu serwera</h2>
  <ul class="dbm-bars"><?php foreach ($data['commands'] as $name => $count): ?><li><span><?= $e($name) ?></span><progress max="<?= $most ?>" value="<?= $count ?>"><?= $count ?></progress><span><?= $number($count) ?></span></li><?php endforeach; ?></ul></section>
