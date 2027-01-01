<?php
declare(strict_types=1);
/**
 * State of the server that runs plugin tests.
 * @var array<string, mixed> $model
 * @var callable(mixed): string $escape
 */
?>
<div class="gen lab lab-environment">
  <section class="lab-card" aria-labelledby="lab-environment-title">
    <header class="lab-environment-head">
      <h2 id="lab-environment-title">Serwer testów pluginów</h2>
      <span class="gen-badge is-<?= $escape($model['tone']) ?>"><?= $escape($model['label']) ?></span>
    </header>
    <p><?= $escape($model['text']) ?></p>
    <dl class="lab-facts">
      <?php foreach ($model['facts'] as $label => $value): ?><div><dt><?= $escape($label) ?></dt><dd><?= $escape($value) ?></dd></div><?php endforeach ?>
    </dl>
    <?php if ($model['action'] !== null || $model['trial'] !== null): ?>
    <div class="lab-buttons">
      <?php if ($model['action'] !== null): ?><a class="gen-primary" href="<?= $escape($model['action']['href']) ?>"><?= $escape($model['action']['label']) ?></a><?php endif ?>
      <?php if ($model['trial'] !== null): ?>
      <form method="post" action="<?= $escape($model['trial']['action']) ?>">
        <?php foreach ($model['trial']['fields'] as $name => $value): ?><input type="hidden" name="<?= $escape($name) ?>" value="<?= $escape($value) ?>"><?php endforeach ?>
        <button class="gen-secondary" type="submit">Próbny start bez pluginu</button>
      </form>
      <?php endif ?>
    </div>
    <?php endif ?>
  </section>
</div>
