<section class="medieval-gateway" aria-label="Rozgrywka na MoonVale">
  <div class="medieval-gateway-header">
    <h2>Wybierz swoją drogę</h2>
    <button type="button" class="medieval-motion" data-medieval-motion hidden>
      <span aria-hidden="true"></span><span data-medieval-motion-label>Wstrzymaj animacje</span>
    </button>
  </div>
  <div class="medieval-gateway-body">
    <div class="medieval-chapters" data-medieval-controls role="group" aria-label="Sceny rozgrywki" hidden>
      <?php foreach (self::CHAPTERS as $chapter => $details): ?>
        <button type="button" class="medieval-chapter" data-medieval-chapter="<?= $chapter ?>"
          aria-pressed="<?= $chapter === self::FIRST_CHAPTER ? 'true' : 'false' ?>">
          <img src="<?= $this->chapterImage($details, '-thumb') ?>" width="128" height="76" alt="" loading="lazy">
          <span><?= htmlspecialchars($details['label'], ENT_QUOTES, 'UTF-8') ?></span>
        </button>
      <?php endforeach; ?>
    </div>
    <div class="medieval-chapter-descriptions" aria-live="polite" aria-atomic="true">
      <?php foreach (self::CHAPTERS as $chapter => $details): ?>
        <div data-medieval-description="<?= $chapter ?>"<?= $chapter === self::FIRST_CHAPTER ? '' : ' hidden' ?>>
          <h3><?= htmlspecialchars($details['title'], ENT_QUOTES, 'UTF-8') ?></h3>
          <p><?= htmlspecialchars($details['description'], ENT_QUOTES, 'UTF-8') ?></p>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
