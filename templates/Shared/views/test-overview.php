<?php
declare(strict_types=1);
/**
 * Live view of the test lab. The root element is also the polling fragment.
 * @var array<string, mixed> $model
 * @var callable(mixed): string $escape
 * @var callable(array<mixed>, string, bool=): void $console
 */
$live = $model['live'];
$stateLabels = ['done' => 'gotowe', 'current' => 'w toku', 'pending' => 'czeka', 'failed' => 'błąd', 'skipped' => 'pominięte'];
?>
<div class="gen lab" data-lab data-lab-poll="<?= $escape($model['poll']['url']) ?>" data-lab-delay="<?= (int) $model['poll']['delay'] ?>">
  <?php if ($live !== null): ?>
  <section class="lab-card lab-live" aria-labelledby="lab-live-title">
    <header class="lab-live-header">
      <svg class="lab-gear" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M19.4 13a7.6 7.6 0 0 0 0-2l2.1-1.6a.5.5 0 0 0 .1-.7l-2-3.4a.5.5 0 0 0-.6-.2l-2.5 1a7.5 7.5 0 0 0-1.7-1l-.4-2.6a.5.5 0 0 0-.5-.5h-4a.5.5 0 0 0-.5.4l-.4 2.7a7.5 7.5 0 0 0-1.7 1l-2.5-1a.5.5 0 0 0-.6.2l-2 3.4a.5.5 0 0 0 .1.7L4.6 11a7.6 7.6 0 0 0 0 2l-2.1 1.6a.5.5 0 0 0-.1.7l2 3.4c.1.2.4.3.6.2l2.5-1c.5.4 1.1.7 1.7 1l.4 2.6c0 .3.2.5.5.5h4c.2 0 .5-.2.5-.4l.4-2.7c.6-.2 1.2-.6 1.7-1l2.5 1c.2.1.5 0 .6-.2l2-3.4a.5.5 0 0 0-.1-.7ZM12 15.5a3.5 3.5 0 1 1 0-7 3.5 3.5 0 0 1 0 7Z"/></svg>
      <div>
        <small>TERAZ TRWA TEST #<?= (int) $live['id'] ?></small>
        <h2 id="lab-live-title"><?= $escape($live['subject']) ?></h2>
        <span><?= $escape($live['title']) ?></span>
      </div>
      <p class="lab-clock"><span>Czas testu</span><strong data-lab-elapsed="<?= (int) $live['elapsed'] ?>"><?= $escape(sprintf('%d:%02d', intdiv($live['elapsed'], 60), $live['elapsed'] % 60)) ?></strong></p>
    </header>
    <div class="lab-now">
      <strong><?= $escape($live['now']) ?></strong>
      <?php if ($live['command'] !== ''): ?><code><?= $escape($live['command']) ?></code><?php endif ?>
      <?php if ($live['progress'] !== null): ?><span>Komenda <?= (int) $live['progress']['done'] ?> z <?= (int) $live['progress']['total'] ?></span>
      <progress max="<?= (int) $live['progress']['total'] ?>" value="<?= (int) $live['progress']['done'] ?>" aria-label="Wykonane komendy"></progress><?php endif ?>
    </div>
    <?php if ($live['stalled']): ?><div class="gen-notice is-warning" role="status">Od ponad minuty nie ma nowych informacji z serwera testowego. Test zostanie przerwany sam, jeśli przekroczy limit czasu.</div><?php endif ?>
    <div class="lab-live-body">
      <?php if ($live['stages'] !== []): ?>
      <ol class="gen-stages" aria-label="Etapy testu">
        <?php foreach ($live['stages'] as $stage): ?>
        <li class="gen-stage is-<?= $escape($stage['state']) ?>"<?= $stage['state'] === 'current' ? ' aria-current="step"' : '' ?>>
          <span class="gen-stage-mark" aria-hidden="true"></span>
          <div><strong><?= $escape($stage['label']) ?></strong><span class="visually-hidden">, <?= $escape($stateLabels[$stage['state']]) ?></span></div>
          <time><?= $escape($stage['time']) ?></time>
        </li>
        <?php endforeach ?>
      </ol>
      <?php endif ?>
      <div class="lab-console-box"><h3>Konsola serwera testowego</h3><?php $console($live['console'], 'Konsola pojawi się, gdy serwer Minecraft zacznie się uruchamiać.', true) ?></div>
    </div>
  </section>
  <?php else: ?>
  <section class="lab-card lab-idle">
    <div>
      <h2><?= $escape($model['queue'] === [] ? 'Teraz nic się nie testuje' : 'Test zaraz się zacznie') ?></h2>
      <p><?= $escape($model['idle']) ?></p>
    </div>
    <?php if ($model['new'] !== null): ?><a class="gen-primary" href="<?= $escape($model['new']) ?>">Nowy test</a><?php endif ?>
  </section>
  <?php endif ?>
  <?php if ($model['warning'] !== ''): ?><div class="gen-notice is-warning" role="alert"><?= $escape($model['warning']) ?></div><?php endif ?>

  <?php if ($model['queue'] !== []): ?>
  <section class="lab-card" aria-labelledby="lab-queue">
    <h2 id="lab-queue">Kolejka <small><?= count($model['queue']) ?></small></h2>
    <ol class="lab-rows">
      <?php foreach ($model['queue'] as $position => $item): ?>
      <li>
        <span class="lab-number"><?= $position + 1 ?></span>
        <div><strong><?= $escape($item['subject']) ?></strong><span><?= $escape($item['title']) ?></span></div>
        <?php if ($model['cancel'] !== null): ?>
        <form method="post" action="<?= $escape($model['cancel']['action']) ?>"><input type="hidden" name="_token" value="<?= $escape($model['cancel']['csrf']) ?>"><input type="hidden" name="run" value="<?= (int) $item['id'] ?>"><button class="gen-secondary" type="submit" aria-label="Anuluj test #<?= (int) $item['id'] ?>">Anuluj</button></form>
        <?php endif ?>
      </li>
      <?php endforeach ?>
    </ol>
  </section>
  <?php endif ?>

  <section class="lab-card" aria-labelledby="lab-results">
    <h2 id="lab-results">Ostatnie wyniki</h2>
    <?php if ($model['results'] === []): ?><p class="gen-empty">Nie ma jeszcze żadnego wyniku. Pierwszy pojawi się tutaj po zakończeniu testu.</p><?php else: ?>
    <ul class="lab-rows">
      <?php foreach ($model['results'] as $item): ?>
      <li class="lab-result">
        <span class="gen-badge is-<?= $escape($item['verdict']['tone']) ?>"><?= $escape($item['verdict']['label']) ?></span>
        <div><strong><?= $escape($item['subject']) ?></strong><span><?= $escape($item['title']) ?></span><?php if ($item['text'] !== ''): ?><p><?= $escape($item['text']) ?></p><?php endif ?></div>
        <time><?= $escape($item['when']) ?></time>
        <?php if ($item['href'] !== null): ?><a class="gen-secondary" href="<?= $escape($item['href']) ?>" aria-label="Raport testu #<?= (int) $item['id'] ?>">Raport</a><?php endif ?>
      </li>
      <?php endforeach ?>
    </ul>
    <?php endif ?>
  </section>
  <p class="gen-poll-note" data-lab-note role="status"></p>
</div>
