<div class="medieval-stage" data-medieval-stage data-medieval-scene="<?= self::FIRST_CHAPTER ?>" aria-hidden="true">
  <div class="medieval-depth">
    <?php foreach (self::CHAPTERS as $chapter => $details): ?>
        <?php if ($chapter !== self::FIRST_CHAPTER): ?>
          <template data-medieval-template="<?= $chapter ?>">
        <?php endif; ?>
        <picture class="medieval-landscape<?= $chapter === self::FIRST_CHAPTER ? ' is-active' : '' ?>" data-medieval-layer="<?= $chapter ?>">
          <source media="(max-width: 767px)" srcset="<?= $this->chapterImage($details, '-mobile') ?>">
          <img src="<?= $this->chapterImage($details) ?>" width="1680" height="<?= $details['height'] ?>" alt=""<?= $chapter === self::FIRST_CHAPTER ? ' fetchpriority="high"' : '' ?>>
        </picture>
        <?php if ($chapter !== self::FIRST_CHAPTER): ?>
          </template>
        <?php endif; ?>
    <?php endforeach; ?>
  </div>
  <div class="medieval-mist"></div>
  <div class="medieval-embers"></div>
  <div class="medieval-weather"></div>
  <div class="medieval-scene-light"></div>
  <div class="medieval-crest">
    <div class="medieval-crest-ring"></div>
    <div class="medieval-crest-shields">
      <?php foreach (self::CHAPTERS as $chapter => $details): ?>
        <img src="<?= $this->asset('img/' . $details['crest']) ?>" width="512" height="512" alt="" data-medieval-crest="<?= $chapter ?>"<?= $chapter === self::FIRST_CHAPTER ? ' class="is-active"' : ' fetchpriority="low"' ?>>
      <?php endforeach; ?>
    </div>
  </div>
</div>
