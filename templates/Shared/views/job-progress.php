<?php
declare(strict_types=1);
/**
 * Staged job progress. The root element is also the polling fragment: while the job is
 * not final it carries data-job-poll, and job-progress.js replaces it with a fresh copy.
 * @var array<string, mixed> $model
 * @var callable(mixed): string $escape
 */
$poll = $model['poll'] ?? null;
$state = !empty($model['failed']) ? 'failed' : (!empty($model['final']) ? 'completed' : 'running');
$stateLabels = ['done' => 'ukończony', 'current' => 'w toku', 'pending' => 'oczekuje', 'failed' => 'błąd', 'skipped' => 'pominięty'];
?>
<section class="gen gen-job is-<?= $state ?>" data-job<?= is_array($poll) ? ' data-job-poll="' . $escape($poll['url']) . '" data-job-delay="' . (int) ($poll['delay'] ?? 2) . '"' : '' ?> aria-labelledby="gen-job-title">
  <header class="gen-job-header">
    <div>
      <small>ZADANIE <?= $escape($model['short_id'] ?? '') ?></small>
      <h2 id="gen-job-title"><?= $escape($model['title'] ?? '') ?></h2>
      <span><?= $escape($model['repository'] ?? '') ?> · szablon <?= $escape($model['template'] ?? '') ?></span>
    </div>
    <span class="gen-badge is-<?= $escape($model['tone'] ?? 'neutral') ?>" data-job-status><?= $escape($model['status_label'] ?? '') ?></span>
  </header>

  <?php if (($model['error'] ?? '') !== ''): ?><div class="gen-notice is-error" role="alert"><?= $escape($model['error']) ?></div><?php endif ?>

  <div class="gen-job-body">
    <ol class="gen-stages" aria-label="Etapy zadania">
      <?php foreach ((array) ($model['stages'] ?? []) as $stage): $stageState = (string) ($stage['state'] ?? 'pending'); ?>
      <li class="gen-stage is-<?= $escape($stageState) ?>"<?= $stageState === 'current' ? ' aria-current="step"' : '' ?>>
        <span class="gen-stage-mark" aria-hidden="true"></span>
        <div><strong><?= $escape($stage['label']) ?></strong><span class="visually-hidden">, <?= $escape($stateLabels[$stageState] ?? $stageState) ?></span><?php if (($stage['detail'] ?? '') !== ''): ?><small><?= $escape($stage['detail']) ?></small><?php endif ?></div>
        <?php if (($stage['time'] ?? '') !== ''): ?><time><?= $escape($stage['time']) ?></time><?php endif ?>
      </li>
      <?php endforeach ?>
    </ol>

    <div class="gen-job-side">
      <?php if (($model['summary'] ?? []) !== []): ?>
      <dl class="gen-values">
        <?php foreach ($model['summary'] as $item): ?><div><dt><?= $escape($item['label']) ?></dt><dd><?= $escape($item['value']) ?></dd></div><?php endforeach ?>
      </dl>
      <?php endif ?>
      <?php if (($model['links'] ?? []) !== []): ?>
      <div class="gen-links">
        <?php foreach ($model['links'] as $link): ?><a class="gen-secondary" href="<?= $escape($link['href']) ?>" rel="noopener noreferrer" target="_blank"><?= $escape($link['label']) ?> <span aria-hidden="true">↗</span></a><?php endforeach ?>
      </div>
      <?php endif ?>
      <?php if (is_array($model['retry'] ?? null)): ?>
      <form class="gen-retry" method="post" action="<?= $escape($model['retry']['action']) ?>">
        <input type="hidden" name="_token" value="<?= $escape($model['retry']['csrf']) ?>">
        <p><?= $escape($model['retry']['description'] ?? '') ?></p>
        <button class="gen-primary" type="submit"<?= !empty($model['retry']['disabled']) ? ' disabled' : '' ?>>Ponów zadanie</button>
      </form>
      <?php endif ?>
    </div>
  </div>

  <?php if (($model['events'] ?? []) !== []): ?>
  <details class="gen-events"<?= $state === 'failed' ? ' open' : '' ?>>
    <summary>Przebieg (<?= count($model['events']) ?>)</summary>
    <ol>
      <?php foreach ($model['events'] as $event): ?><li class="is-<?= $escape($event['tone'] ?? 'info') ?>"><time><?= $escape($event['time']) ?></time><span><?= $escape($event['message']) ?></span></li><?php endforeach ?>
    </ol>
  </details>
  <?php endif ?>
  <p class="gen-poll-note" data-job-note role="status" aria-live="polite"><?= is_array($poll) ? 'Postęp odświeża się automatycznie.' : '' ?></p>
</section>
