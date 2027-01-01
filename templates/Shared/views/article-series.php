<?php

declare(strict_types=1);

/** @var array $model */
/** @var callable(mixed): string $escape */
$count = (int) $model['count'];
?>
<section class="wiki-v2 article-catalog article-series container" lang="en" aria-labelledby="article-series-title"<?= ($model['accent'] ?? '') !== '' ? ' data-accent="' . $escape($model['accent']) . '"' : '' ?>>
    <div class="wiki-directory">
        <nav class="article-series-trail" aria-label="Breadcrumb">
            <a href="<?= $escape($model['back']) ?>">Articles</a>
            <?php foreach ($model['categories'] as $category): ?>
                <span aria-hidden="true">/</span><a href="<?= $escape($category['href']) ?>"><?= $escape($category['name']) ?></a>
            <?php endforeach; ?>
        </nav>
        <header class="wiki-project-hero article-catalog-card article-series-hero"<?= ($model['accent'] ?? '') !== '' ? ' data-accent="' . $escape($model['accent']) . '"' : '' ?>>
            <div class="wiki-eyebrow article-series-eyebrow">
                <?php if (($model['icon'] ?? '') !== ''): ?><img class="article-catalog-icon" src="<?= $escape($model['icon']) ?>" alt="" width="20" height="20" decoding="async"><?php endif; ?>
                <span>Course · <?= $escape($count) ?> <?= $count === 1 ? 'lesson' : 'lessons' ?></span>
            </div>
            <h1 id="article-series-title" lang="<?= $escape($model['language']) ?>"><?= $escape($model['title']) ?></h1>
            <?php if ($model['description'] !== ''): ?><p lang="<?= $escape($model['language']) ?>"><?= $escape($model['description']) ?></p><?php endif; ?>
            <a class="wiki-primary" href="<?= $escape($model['start']) ?>">Start with lesson 1 <span aria-hidden="true">→</span></a>
        </header>

        <section class="article-series-lessons" aria-labelledby="article-series-contents">
            <div class="wiki-chapter-heading">
                <h2 id="article-series-contents">Course contents</h2>
                <span><?= $escape($count) ?> <?= $count === 1 ? 'lesson' : 'lessons' ?></span>
            </div>
            <ol class="wiki-chapters article-series-list" role="list">
                <?php foreach ($model['lessons'] as $index => $lesson): ?>
                    <li>
                        <a class="wiki-chapter" href="<?= $escape($lesson['href']) ?>">
                            <span class="wiki-chapter-number"><?= $escape(str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT)) ?></span>
                            <div class="article-series-lesson">
                                <h3 lang="<?= $escape($lesson['language']) ?>"><?= $escape($lesson['title']) ?></h3>
                                <p lang="<?= $escape($lesson['language']) ?>"><?= $escape($lesson['summary']) ?></p>
                                <?php if ($lesson['date'] !== ''): ?><time datetime="<?= $escape($lesson['date']) ?>"><?= $escape($lesson['date']) ?></time><?php endif; ?>
                            </div>
                            <span class="wiki-chapter-arrow" aria-hidden="true">→</span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ol>
        </section>
    </div>
</section>
