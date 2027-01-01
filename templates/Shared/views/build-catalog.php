<?php

declare(strict_types=1);

$project = $model['project'] ?? [];
$size = static function (?int $bytes): string {
    if ($bytes === null) { return 'Size unknown'; }
    if ($bytes >= 1048576) { return number_format($bytes / 1048576, 2, '.', ' ') . ' MB'; }
    return $bytes >= 1024 ? number_format($bytes / 1024, 1, '.', ' ') . ' KB' : $bytes . ' B';
};
$renderDate = static function (string $date, bool $showTime = false) use ($escape): void {
    if ($date !== '') {
        $label = str_replace('T', ' ', substr($date, 0, $showTime ? 16 : 10));
        if ($showTime && str_ends_with($date, 'Z')) {
            $label .= ' UTC';
        }
        ?><time datetime="<?= $escape(str_replace(' ', 'T', $date)) ?>"><?= $escape($label) ?></time><?php
    }
};
$renderChannel = static function (string $channel) use ($escape, $model): void {
    ?><span class="project-catalog__tag project-catalog__tag--<?= $escape($channel) ?>"><?= $escape($model['channels'][$channel] ?? ucfirst($channel)) ?></span><?php
};
$names = static fn (array $values): string => implode(', ', array_map(ucfirst(...), $values));
$projectPath = $project === [] ? '' : '/builds/' . rawurlencode($project['slug']);
?>
<div class="wiki-v2 container project-catalog build-catalog" lang="en">
<?php if ($model['view'] === 'index'): ?>
    <div class="wiki-directory">
        <header class="wiki-directory-hero">
            <span class="wiki-eyebrow">BUILD EXPLORER</span>
            <h1>Every version.<br><span>Ready to download.</span></h1>
            <p>Pick a project, then download a compatible file or browse its releases.</p>
            <div class="build-catalog__hero-links">
                <a class="build-catalog__secondary" href="/builds/api">Build Explorer API</a>
                <a class="build-catalog__secondary" href="/projects">About the projects</a>
            </div>
        </header>
        <section aria-labelledby="build-projects">
            <div class="wiki-chapter-heading">
                <h2 id="build-projects">Projects</h2>
                <span><?= count($model['rows']) ?> <?= count($model['rows']) === 1 ? 'project' : 'projects' ?></span>
            </div>
            <?php if ($model['rows'] === []): ?><p>No projects have been published yet.</p><?php endif; ?>
            <div class="wiki-chapters">
                <?php foreach ($model['rows'] as $entry): ?>
                    <?php $path = '/builds/' . rawurlencode($entry['slug']); ?>
                    <article class="wiki-chapter project-catalog__row build-catalog__project">
                        <span class="project-catalog__icon" aria-hidden="true">
                            <?php if ($entry['icon'] !== ''): ?><img src="<?= $escape($entry['icon']) ?>" alt="" width="72" height="72" loading="lazy" decoding="async"><?php else: ?><?= $escape(mb_strtoupper(mb_substr($entry['name'], 0, 1))) ?><?php endif; ?>
                        </span>
                        <div class="project-catalog__row-text">
                            <div class="project-catalog__title">
                                <h3><a href="<?= $escape($path . '/explore') ?>"><?= $escape($entry['name']) ?></a></h3>
                                <?php if ($entry['latest'] !== null): ?>
                                    <div class="project-catalog__tags">
                                        <?php $renderChannel($entry['latest']['channel']); ?>
                                        <span>Latest: <?= $escape($entry['latest']['version']) ?></span>
                                        <?php $renderDate($entry['latest']['date']); ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <?php if ($entry['summary'] !== ''): ?><p><?= $escape($entry['summary']) ?></p><?php endif; ?>
                        </div>
                        <div class="build-catalog__row-actions">
                            <?php if ($entry['downloadable']): ?><a class="project-catalog__button" href="<?= $escape($path . '/download') ?>">Download</a><?php endif; ?>
                            <a class="build-catalog__secondary" href="<?= $escape($path . '/explore') ?>"><?= $escape($entry['count']) ?> <?= $entry['count'] === 1 ? 'release' : 'releases' ?></a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    </div>
<?php else: ?>
    <div class="wiki-topline">
        <nav aria-label="Breadcrumb">
            <a href="/builds">Build Explorer</a><span aria-hidden="true">/</span>
            <?php if ($model['view'] === 'releases'): ?>
                <span aria-current="page"><?= $escape($project['name']) ?></span>
            <?php else: ?>
                <a href="<?= $escape($projectPath . '/explore') ?>"><?= $escape($project['name']) ?></a><span aria-hidden="true">/</span>
                <span aria-current="page"><?= $escape($model['view'] === 'download' ? 'Download' : $model['release']['version']) ?></span>
            <?php endif; ?>
        </nav>
    </div>
    <header class="project-catalog__identity">
        <span class="project-catalog__icon" aria-hidden="true">
            <?php if ($project['icon'] !== ''): ?><img src="<?= $escape($project['icon']) ?>" alt="" width="112" height="112"><?php else: ?><?= $escape(mb_strtoupper(mb_substr($project['name'], 0, 1))) ?><?php endif; ?>
        </span>
        <div class="project-catalog__identity-text">
            <h1><?= $escape($model['view'] === 'download' ? 'Download ' . $project['name'] : ($model['view'] === 'release' ? ($model['release_title'] ?? $project['name'] . ' ' . $model['release']['version']) : $project['name'])) ?></h1>
            <?php if ($model['view'] === 'release'): ?>
                <?php if (($model['release']['summary'] ?? '') !== ''): ?><p><?= $escape($model['release']['summary']) ?></p><?php endif; ?>
                <?php if (!empty($model['release']['edit_href'])): ?><a class="project-catalog__edit-link" href="<?= $escape($model['release']['edit_href']) ?>">Edit release</a><?php endif; ?>
            <?php elseif ($model['view'] === 'releases'): ?>
                <p><?= $escape($project['summary'] !== '' ? $project['summary'] : 'All published releases and their files.') ?></p>
            <?php else: ?>
                <p><?= $model['application'] ? 'Choose your system and release channel.' : 'Choose your platform, Minecraft version and release channel.' ?></p>
            <?php endif; ?>
        </div>
        <?php if ($model['view'] === 'releases'): ?>
            <div class="project-catalog__cta">
                <?php if ($model['downloadable']): ?><a class="project-catalog__button" href="<?= $escape($projectPath . '/download') ?>">Download</a><?php endif; ?>
                <a class="build-catalog__secondary" href="<?= $escape('/project/' . rawurlencode((string) $project['slug'])) ?>">About this project</a>
            </div>
        <?php endif; ?>
    </header>

    <?php if ($model['view'] === 'releases'): ?>
        <section class="wiki-article project-catalog__content">
            <h2 class="wiki-sr-only">Releases</h2>
            <?php if (count($model['filters']) > 2): ?>
                <nav class="project-catalog__channels" aria-label="Release channels">
                    <?php foreach ($model['filters'] as $filter): ?><a href="<?= $escape($filter['href']) ?>"<?= $filter['active'] ? ' aria-current="page"' : '' ?>><?= $escape($filter['label']) ?></a><?php endforeach; ?>
                </nav>
            <?php endif; ?>
            <?php if ($model['rows'] === []): ?><p>No releases on this page.</p><?php endif; ?>
            <?php foreach ($model['rows'] as $row): ?>
                <article class="project-catalog__version">
                    <div>
                        <div class="project-catalog__tags"><?php $renderChannel($row['channel']); ?><?php $renderDate($row['date'], showTime: true); ?></div>
                        <h3><a href="<?= $escape($row['href']) ?>"><?= $escape(($row['title'] ?? '') !== '' ? $row['title'] : $row['version']) ?></a></h3>
                        <?php if (($row['summary'] ?? '') !== ''): ?><p><?= $escape($row['summary']) ?></p><?php endif; ?>
                        <div class="project-catalog__meta">
                            <?php if (($row['title'] ?? '') !== ''): ?><span><?= $escape($row['version']) ?></span><?php endif; ?>
                            <?php if ($row['build'] !== ''): ?><span>Build <?= $escape($row['build']) ?></span><?php endif; ?>
                            <?php if ($row['platforms'] !== []): ?><span><?= $escape($names($row['platforms'])) ?></span><?php endif; ?>
                            <?php if ($row['gameVersions'] !== []): ?><span>Minecraft <?= $escape(implode(', ', array_slice($row['gameVersions'], 0, 4))) ?><?= count($row['gameVersions']) > 4 ? ' +' . (count($row['gameVersions']) - 4) : '' ?></span><?php endif; ?>
                        </div>
                    </div>
                    <div class="build-catalog__row-actions">
                        <?php if ($row['downloads'] !== []): ?><a class="project-catalog__button" href="<?= $escape($row['href']) ?>" data-project-download="<?= $escape(json_encode($row['downloads'], JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE)) ?>" aria-haspopup="dialog">Download</a><?php endif; ?>
                        <a class="build-catalog__secondary" href="<?= $escape($row['href']) ?>">Details</a>
                        <?php if (!empty($row['edit_href'])): ?><a class="project-catalog__edit-link" href="<?= $escape($row['edit_href']) ?>" aria-label="Edit release <?= $escape($row['version']) ?>">Edit release</a><?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
            <?php if ($model['previous'] !== '' || $model['next'] !== ''): ?>
                <nav class="project-catalog__actions project-catalog__pager" aria-label="Releases pagination">
                    <?php if ($model['previous'] !== ''): ?><a href="<?= $escape($model['previous']) ?>">← Newer</a><?php endif; ?>
                    <span>Page <?= $escape($model['page']) ?></span>
                    <?php if ($model['next'] !== ''): ?><a href="<?= $escape($model['next']) ?>">Older →</a><?php endif; ?>
                </nav>
            <?php endif; ?>
        </section>
    <?php elseif ($model['view'] === 'release'): ?>
        <?php $release = $model['release']; ?>
        <div class="project-catalog__layout project-catalog__layout--detail build-catalog__release-layout">
            <aside class="project-catalog__sidebar build-catalog__release-sidebar" aria-label="Downloads and release details">
                <?php foreach ($release['files'] as $file): ?>
                    <article class="wiki-sidebar project-catalog__panel build-catalog__file">
                        <a class="project-catalog__button build-catalog__download" href="<?= $escape($file['href']) ?>" aria-label="Download <?= $escape($file['name']) ?>">
                            Download<?php if (count($release['files']) > 1): ?> · <?= $escape($names([$file['platform']])) ?><?php endif; ?>
                        </a>
                        <div class="build-catalog__file-info">
                            <span class="build-catalog__filename"><?= $escape($file['name']) ?></span>
                            <?php if (!empty($file['edit_href'])): ?><a class="project-catalog__edit-link" href="<?= $escape($file['edit_href']) ?>" aria-label="Edit build <?= $escape($file['name']) ?>">Edit build</a><?php endif; ?>
                            <div class="project-catalog__meta">
                                <span><?= $escape($size($file['size'])) ?></span>
                                <?php if ($file['java'] !== null): ?><span>Java <?= $escape($file['java']) ?></span><?php endif; ?>
                            </div>
                        </div>
                        <div class="build-catalog__compatibility">
                            <h2>Platforms</h2>
                            <ul class="build-catalog__chips" role="list">
                                <li class="build-catalog__platform-primary"><?= $escape($names([$file['platform']])) ?><span class="wiki-sr-only"> (primary)</span></li>
                                <?php foreach ($file['compatible'] as $platform): ?><li><?= $escape($names([$platform])) ?></li><?php endforeach; ?>
                            </ul>
                        </div>
                        <?php if ($file['gameVersions'] !== []): ?>
                            <div class="build-catalog__compatibility">
                                <h2>Minecraft versions</h2>
                                <ul class="build-catalog__chips build-catalog__game-versions" role="list">
                                    <?php foreach ($file['gameVersions'] as $version): ?><li><?= $escape($version) ?></li><?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>
                        <?php if ($file['sha256'] !== ''): ?><details class="build-catalog__checksum"><summary>SHA-256 checksum</summary><code><?= $escape($file['sha256']) ?></code></details><?php endif; ?>
                    </article>
                <?php endforeach; ?>
                <?php if ($release['files'] === []): ?><p role="status">This release has no files.</p><?php endif; ?>
                <section class="wiki-sidebar project-catalog__panel">
                    <h2>Release details</h2>
                    <dl class="build-catalog__facts">
                        <div><dt>Version</dt><dd><?= $escape($release['version']) ?></dd></div>
                        <div><dt>Channel</dt><dd><?php $renderChannel($release['channel']); ?></dd></div>
                        <?php if ($release['build'] !== ''): ?><div><dt>Build</dt><dd><?= $escape($release['build']) ?></dd></div><?php endif; ?>
                        <?php foreach ($release['facts'] as $label => $value): ?><div><dt><?= $escape($label) ?></dt><dd><?= $escape($value) ?></dd></div><?php endforeach; ?>
                    </dl>
                    <a class="project-catalog__all-builds" href="<?= $escape($projectPath . '/explore') ?>">All releases <span aria-hidden="true">→</span></a>
                </section>
            </aside>
            <div class="build-catalog__main">
                <?php if (trim($release['changelog']) !== '' || $release['commits'] === []): ?>
                    <section class="wiki-article project-catalog__content" aria-labelledby="release-notes">
                        <h2 id="release-notes">What changed</h2>
                        <?php if (trim($release['changelog']) !== ''): ?>
                            <div class="wiki-prose"><?php $this->render_rich_content($release['changelog'], $model['changelog_render_format'] ?? 'text'); ?></div>
                        <?php else: ?>
                            <p>No release notes.</p>
                        <?php endif; ?>
                    </section>
                <?php endif; ?>
                <?php if ($release['commits'] !== []): ?>
                    <details class="wiki-article build-catalog__commits">
                        <summary>Commits (<?= count($release['commits']) ?>)</summary>
                        <ul><?php foreach ($release['commits'] as $commit): ?><li><code><?= $escape(substr((string) ($commit['sha'] ?? ''), 0, 7)) ?></code> <?= $escape(trim((string) ($commit['message'] ?? ''))) ?></li><?php endforeach; ?></ul>
                    </details>
                <?php endif; ?>
            </div>
        </div>
    <?php else: ?>
        <section class="wiki-article project-catalog__content">
            <form class="build-catalog__form" action="<?= $escape($projectPath . '/download') ?>" method="get">
                <?php foreach ($model['fields'] as $name => $field): ?>
                    <label><span><?= $escape($field['label']) ?></span>
                        <select name="<?= $escape($name) ?>"><?php foreach ($field['options'] as $value => $label): ?><option value="<?= $escape($value) ?>"<?= (string) $value === $field['value'] ? ' selected' : '' ?>><?= $escape($label) ?></option><?php endforeach; ?></select>
                    </label>
                <?php endforeach; ?>
                <button class="project-catalog__button" type="submit">Find build</button>
            </form>
            <?php if ($model['files'] === []): ?><p role="status"><?= $model['application'] ? 'No installer matches' : 'No build matches' ?> these options.</p><?php endif; ?>
            <?php foreach ($model['files'] as $file): ?>
                <article class="project-catalog__version">
                    <div>
                        <div class="project-catalog__tags"><?php $renderChannel($file['channel']); ?><?php $renderDate($file['date']); ?></div>
                        <h3><?= $escape($project['name'] . ' ' . $file['version']) ?></h3>
                        <div class="project-catalog__meta"><span><?= $escape($names([$file['platform']])) ?></span><span><?= $escape($file['name']) ?></span><span><?= $escape($size($file['size'])) ?></span></div>
                        <?php if ($file['sha256'] !== ''): ?><details class="build-catalog__checksum"><summary>SHA-256 checksum</summary><code><?= $escape($file['sha256']) ?></code></details><?php endif; ?>
                    </div>
                    <a class="project-catalog__button" href="<?= $escape($file['href']) ?>" aria-label="Download <?= $escape($file['name']) ?>">Download</a>
                </article>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>
<?php endif; ?>
</div>
<?php if (in_array($model['view'], ['index', 'releases'], true)) { \SyntaxDevTeam\Cms\Templates\Shared\BuildDownloadDialog::render(); } ?>
