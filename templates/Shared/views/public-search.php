<?php

declare(strict_types=1);

/** @var array $model */
/** @var Closure $escape */
$labels = $model['labels'];
?>
<section class="wiki-v2 public-search container" lang="<?= $escape($model['language']) ?>" aria-labelledby="public-search-title">
    <div class="wiki-directory">
        <header class="wiki-directory-hero">
            <h1 id="public-search-title"><?= $escape($labels['title']) ?></h1>
            <p><?= $escape($labels['lead']) ?></p>
            <form class="wiki-search public-search-form" action="/search" method="get" role="search" aria-label="<?= $escape($labels['title']) ?>">
                <label for="public-search-query"><?= $escape($labels['field']) ?></label>
                <input id="public-search-query" name="q" type="search" maxlength="100" value="<?= $escape($model['query']) ?>" placeholder="<?= $escape($labels['field']) ?>" enterkeyhint="search">
                <button type="submit"><?= $escape($labels['submit']) ?></button>
            </form>
        </header>
        <?php if ($model['groups'] === []): ?>
            <p class="public-search-empty" role="status"><?= $escape($model['searched'] ? $labels['empty'] : $labels['hint']) ?></p>
        <?php endif; ?>
        <?php foreach ($model['groups'] as $index => $group): ?>
            <section class="public-search-group" aria-labelledby="public-search-group-<?= $escape($index) ?>">
                <div class="wiki-directory-heading">
                    <h2 id="public-search-group-<?= $escape($index) ?>"><?= $escape($group['label']) ?></h2>
                    <span><?= $escape($group['total']) ?></span>
                </div>
                <ul class="public-search-results" role="list">
                    <?php foreach ($group['items'] as $item): ?>
                        <?php $language = $item['language'] === 'und' ? '' : ' lang="' . $escape($item['language']) . '"'; ?>
                        <li><a href="<?= $escape($item['href']) ?>"<?= $language ?>>
                            <strong><?= $escape($item['title']) ?></strong>
                            <?php if ($item['summary'] !== ''): ?><span><?= $escape($item['summary']) ?></span><?php endif; ?>
                        </a></li>
                    <?php endforeach; ?>
                </ul>
                <?php if ($group['total'] > count($group['items'])): ?><p class="public-search-more"><?= $escape($labels['more']) ?></p><?php endif; ?>
            </section>
        <?php endforeach; ?>
    </div>
</section>
