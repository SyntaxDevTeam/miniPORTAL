<?php
declare(strict_types=1);
/**
 * Readable test report: verdict, cause and advice first, then every check, errors and the console.
 * @var array<string, mixed> $model
 * @var callable(mixed): string $escape
 * @var callable(array<mixed>, string, bool=): void $console
 */
$tone = $model['verdict']['tone'];
$counts = $model['counts'];
$labels = ['done' => 'Zaliczone', 'failed' => 'Problemy', 'observed' => 'Do oceny', 'skipped' => 'Nie sprawdzono', 'manual' => 'Do sprawdzenia ręcznie'];
?>
<div class="gen lab">
  <section class="lab-card lab-verdict is-<?= $escape($tone) ?>">
    <div class="lab-verdict-head">
      <span class="lab-verdict-mark" aria-hidden="true"><?= ['success' => '✓', 'danger' => '✕', 'warning' => '!'][$tone] ?? 'i' ?></span>
      <div><small>TEST #<?= (int) $model['id'] ?> · <?= $escape($model['title']) ?></small><h2><?= $escape($model['verdict']['label']) ?></h2><span><?= $escape($model['subject']) ?></span></div>
    </div>
    <dl class="lab-explain">
      <div><dt>Co się stało</dt><dd><?= $escape($model['cause']) ?></dd></div>
      <?php if ($model['advice'] !== ''): ?><div><dt>Co zrobić</dt><dd><?= $escape($model['advice']) ?></dd></div><?php endif ?>
    </dl>
    <?php if (array_sum($counts) > 0): ?><ul class="lab-counts"><?php foreach ($counts as $key => $count): if ($count > 0): ?><li class="is-<?= $key ?>"><strong><?= (int) $count ?></strong> <?= $labels[$key] ?></li><?php endif; endforeach ?></ul><?php endif ?>
    <?php if ($model['actions'] !== []): ?><div class="gen-links"><?php foreach ($model['actions'] as $action): ?><a class="<?= !empty($action['primary']) ? 'gen-primary' : 'gen-secondary' ?>" href="<?= $escape($action['href']) ?>"><?= $escape($action['label']) ?></a><?php endforeach ?></div><?php endif ?>
  </section>

  <?php if ($model['versions'] !== []): ?>
  <section class="lab-card"><h2>Wyniki całego zestawu</h2>
    <ul class="lab-rows"><?php foreach ($model['versions'] as $item): ?><li class="lab-result"><span class="gen-badge is-<?= $escape($item['verdict']['tone']) ?>"><?= $escape($item['verdict']['label']) ?></span><div><strong><?= $escape($item['version']) ?></strong><span><?= $escape($item['title']) ?></span></div><?php if ($item['current']): ?><small aria-current="page">Ten raport</small><?php elseif ($item['href'] !== null): ?><a class="gen-secondary" href="<?= $escape($item['href']) ?>" aria-label="Raport: <?= $escape($item['version'] . ', ' . $item['title']) ?>">Raport</a><?php endif ?></li><?php endforeach ?></ul></section>
  <?php endif ?>

  <?php if ($model['checks'] !== []): ?>
  <section class="lab-card" aria-labelledby="lab-checks">
    <h2 id="lab-checks">Sprawdzone punkty</h2>
    <?php foreach ($model['checks'] as $check): ?>
    <details class="lab-check is-<?= $escape($check['state']) ?>"<?= in_array($check['state'], ['failed', 'observed'], true) ? ' open' : '' ?>>
      <summary><span class="lab-check-mark" aria-hidden="true"></span><strong><?= $escape($check['title']) ?></strong><small><?= $escape($check['label']) ?></small></summary>
      <?php if ($check['problem'] !== null): ?>
      <dl class="lab-problem"><div><dt>Nie powiódł się krok</dt><dd><code><?= $escape($check['problem']['expected']) ?></code></dd></div><div><dt>Co było zamiast tego</dt><dd><?= nl2br($escape($check['problem']['seen'])) ?></dd></div></dl>
      <?php endif ?>
      <?php foreach ($check['steps'] as $step): ?>
      <div class="lab-talk"><code>&gt; <?= $escape($step['line']) ?></code><?php if ($step['answer'] === null): ?><em>Scenariusz nie zapisał odpowiedzi.</em><?php elseif (trim($step['answer']) === ''): ?><em>Brak odpowiedzi.</em><?php else: ?><p><?= nl2br($escape(trim($step['answer']))) ?></p><?php endif ?></div>
      <?php endforeach ?>
    </details>
    <?php endforeach ?>
  </section>
  <?php endif ?>

  <?php if ($model['manual'] !== []): ?>
  <section class="lab-card"><h2>Do sprawdzenia ręcznie</h2><p class="gen-hint">Tych punktów arkusza automat nie sprawdza.</p>
    <ul class="lab-manual"><?php foreach ($model['manual'] as $point): ?><li><strong><?= $escape($point['title']) ?></strong><span><?= $escape($point['text']) ?></span></li><?php endforeach ?></ul></section>
  <?php endif ?>

  <?php if ($model['plugins'] !== []): ?>
  <section class="lab-card"><h2>Pozostałe pluginy na serwerze</h2>
    <ul class="lab-rows"><?php foreach ($model['plugins'] as $item): ?><li class="lab-result"><span class="gen-badge is-<?= $item['ok'] ? 'success' : 'warning' ?>"><?= $escape($item['state']) ?></span><div><strong><?= $escape($item['title']) ?></strong><span><?= $escape($item['text']) ?></span><small>SHA-256: <code><?= $escape($item['sha256']) ?></code></small></div></li><?php endforeach ?></ul></section>
  <?php endif ?>

  <?php if ($model['findings'] !== []): ?>
  <section class="lab-card"><h2>Co znalazł skan bezpieczeństwa</h2>
    <ul class="lab-manual"><?php foreach ($model['findings'] as $finding): ?><li><strong><?= $escape($finding['rule'] ?? '') ?></strong><code><?= $escape($finding['entry'] ?? '') ?></code></li><?php endforeach ?></ul></section>
  <?php endif ?>

  <?php if ($model['alerts'] !== []): ?>
  <section class="lab-card"><h2>Błędy z serwera</h2><p class="gen-hint">Pełne treści błędów z logu. Pominięto te, które serwer bez internetu zgłasza zawsze.</p><?php $console($model['alerts'], '') ?></section>
  <?php endif ?>

  <section class="lab-card">
    <details class="lab-more"<?= $model['checks'] === [] && $model['console'] !== [] ? ' open' : '' ?>><summary>Pełna konsola serwera <small><?= $model['console'] === [] ? 'brak zapisu' : (int) $model['console_lines'] . ' linii' ?></small></summary>
      <?php $console($model['console'], 'Serwer Minecraft nie wystartował albo zapis konsoli tego testu już usunięto.') ?></details>
    <details class="lab-more"><summary>Przebieg i szczegóły techniczne</summary>
      <div class="gen-job-body">
        <ol class="gen-stages"><?php foreach ($model['stages'] as $stage): ?><li class="gen-stage is-<?= $escape($stage['state']) ?>"><span class="gen-stage-mark" aria-hidden="true"></span><div><strong><?= $escape($stage['label']) ?></strong></div><time><?= $escape($stage['time']) ?></time></li><?php endforeach ?></ol>
        <dl class="gen-values"><?php foreach ($model['facts'] as $fact): ?><div><dt><?= $escape($fact['label']) ?></dt><dd><?= $escape($fact['value']) ?></dd></div><?php endforeach ?></dl>
      </div></details>
  </section>
</div>
