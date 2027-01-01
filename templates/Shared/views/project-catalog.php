<?php

declare(strict_types=1);

$project = $model['project'];
$builds = $model['builds'];
$latest = $model['latest'] ?? null;
$versions = $model['versions'] && $builds !== null;
$filters = array_filter(['q' => $model['search'], 'category' => $model['category']], static fn (string $value): bool => $value !== '');
$catalogUrl = '/projects' . ($filters === [] ? '' : '?' . http_build_query($filters));
// Friendly address /project/{slug}[/versions[/{channel}][/page/{n}]]; the catalogue search context stays in the query string.
$projectUrl = static function (string $slug, array $query = []): string {
    $path = '/project/' . rawurlencode($slug);
    if (($query['tab'] ?? '') === 'versions') {
        $path .= '/versions' . (($query['channel'] ?? '') !== '' ? '/' . rawurlencode((string) $query['channel']) : '');
        $path .= (int) ($query['page'] ?? 1) > 1 ? '/page/' . (int) $query['page'] : '';
    }
    unset($query['tab'], $query['channel'], $query['page']);

    return $path . ($query === [] ? '' : '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986));
};

$renderIcon = static function (array $entry) use ($escape): void {
    ?>
    <span class="project-catalog__icon" aria-hidden="true">
        <?php if ($entry['icon'] !== ''): ?>
            <img src="<?= $escape($entry['icon']) ?>" alt="" width="72" height="72" loading="lazy" decoding="async">
        <?php else: ?>
            <?= $escape(mb_strtoupper(mb_substr($entry['name'], 0, 1))) ?>
        <?php endif; ?>
    </span>
    <?php
};
$renderStatus = static function (array $entry) use ($escape): void {
    if ($entry['status'] === '') {
        return;
    }
    ?>
    <span class="project-catalog__tag project-catalog__status project-catalog__status--<?= $escape($entry['state'] ?? '') ?>"><?= $escape($entry['status']) ?></span>
    <?php
};
$renderDownload = static function (array $release, bool $overview = false) use ($escape): void {
    ?>
    <?php $downloads = $release['downloads'] ?? []; ?>
    <a class="project-catalog__button" href="<?= $escape($release['href']) ?>"
        <?php if ($downloads !== []): ?><?= $overview ? 'data-project-download-overview ' : '' ?>data-project-download="<?= $escape(json_encode($downloads, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE)) ?>" aria-haspopup="dialog"<?php endif; ?>>
        <?= $downloads !== [] ? 'Download' : 'View files' ?>
    </a>
    <?php
};
$renderEdit = static function (array $entry) use ($escape): void {
    if (!empty($entry['edit_href'])) {
        $label = $entry['edit_label'] ?? 'Edit release';
        ?><a class="project-catalog__edit-link" href="<?= $escape($entry['edit_href']) ?>" aria-label="<?= $escape($label . ' ' . $entry['version']) ?>"><?= $escape($label) ?></a><?php
    }
};
$renderVersion = static function (array $release, bool $overview = false) use ($escape, $model, $renderDownload, $renderEdit): void {
    $platforms = implode(', ', array_map(ucfirst(...), $release['platforms']));
    $gameVersions = $release['gameVersions'];
    ?>
    <article class="project-catalog__version">
        <div>
            <div class="project-catalog__tags">
                <span class="project-catalog__tag project-catalog__tag--<?= $escape($release['channel']) ?>"><?= $escape($model['channels'][$release['channel']]) ?></span>
                <?php if ($release['date'] !== ''): ?><time datetime="<?= $escape(str_replace(' ', 'T', $release['date'])) ?>"><?= $escape(substr($release['date'], 0, 10)) ?></time><?php endif; ?>
            </div>
            <h3><a href="<?= $escape($release['href']) ?>"><?= $escape($release['version']) ?></a></h3>
            <div class="project-catalog__meta">
                <?php if ($release['build'] !== ''): ?><span>Build <?= $escape($release['build']) ?></span><?php endif; ?>
                <?php if ($platforms !== ''): ?><span>Platforms in this release: <?= $escape($platforms) ?></span><?php endif; ?>
                <?php if ($gameVersions !== []): ?>
                    <span>Minecraft <?= $escape(implode(', ', array_slice($gameVersions, 0, 4))) ?><?= count($gameVersions) > 4 ? ' +' . (count($gameVersions) - 4) : '' ?></span>
                <?php endif; ?>
            </div>
            <?php $renderEdit($release); ?>
        </div>
        <?php if (!$overview) { $renderDownload($release); } ?>
    </article>
    <?php
};
$renderRecentBuild = static function (string $label, array $build, bool $showChannel = false) use ($escape, $model, $renderEdit): void {
    ?>
    <div class="project-catalog__recent-build">
        <h3><?= $escape($label) ?></h3>
        <?php if ($showChannel || $build['date'] !== '' || ($build['build'] ?? '') !== ''): ?>
            <div class="project-catalog__tags">
                <?php if ($showChannel): ?><span class="project-catalog__tag project-catalog__tag--<?= $escape($build['channel']) ?>"><?= $escape($model['channels'][$build['channel']] ?? strtoupper($build['channel'])) ?></span><?php endif; ?>
                <?php if (($build['build'] ?? '') !== ''): ?><span>Build <?= $escape($build['build']) ?></span><?php endif; ?>
                <?php if ($build['date'] !== ''): ?><time datetime="<?= $escape(str_replace(' ', 'T', $build['date'])) ?>"><?= $escape(substr($build['date'], 0, 10)) ?></time><?php endif; ?>
            </div>
        <?php endif; ?>
        <a href="<?= $escape($build['href']) ?>"><?= $escape($build['version']) ?></a>
        <?php $renderEdit($build); ?>
    </div>
    <?php
};
?>
<div class="wiki-v2 container project-catalog" lang="en">
    <?php if ($project === []): ?>
    <div class="wiki-directory">
        <header class="wiki-directory-hero">
            <span class="wiki-eyebrow">THE PROJECT LIBRARY</span>
            <h1>Our projects.<br><span>Built to be used.</span></h1>
            <p>Discover plugins, applications and open-source tools.</p>
            <form class="wiki-search project-catalog__search" action="/projects" method="get" role="search" aria-label="Search projects">
                <label for="project-search">Search projects</label>
                <input type="search" id="project-search" name="q" value="<?= $escape($model['search']) ?>" maxlength="120" placeholder="Search projects…">
                <?php if ($model['category'] !== ''): ?><input type="hidden" name="category" value="<?= $escape($model['category']) ?>"><?php endif; ?>
                <button class="project-catalog__button" type="submit">Search</button>
            </form>
        </header>
        <div class="project-catalog__layout">
            <aside class="wiki-sidebar project-catalog__filters" aria-label="Project categories">
                <details class="wiki-document-menu" open>
                    <summary>Categories<span><?= count($model['categories']) ?></span></summary>
                    <nav aria-label="Categories">
                        <?php foreach (['' => 'All projects'] + $model['categories'] as $slug => $category): ?>
                            <?php $categoryQuery = array_filter(['q' => $model['search'], 'category' => (string) $slug], static fn (string $value): bool => $value !== ''); ?>
                            <a href="<?= $escape('/projects' . ($categoryQuery === [] ? '' : '?' . http_build_query($categoryQuery))) ?>"<?= (string) $slug === $model['category'] ? ' aria-current="page"' : '' ?>><?= $escape($category) ?></a>
                        <?php endforeach; ?>
                    </nav>
                </details>
            </aside>
            <section class="wiki-main" aria-labelledby="project-results">
                <div class="wiki-chapter-heading project-catalog__results-heading">
                    <h2 id="project-results"><?= $escape($model['categories'][$model['category']] ?? 'All projects') ?></h2>
                    <span><?= count($model['rows']) ?> <?= count($model['rows']) === 1 ? 'project' : 'projects' ?><?php if ($filters !== []): ?> · <a class="project-catalog__clear" href="/projects">Clear filters</a><?php endif; ?></span>
                </div>
                <?php if ($model['rows'] === []): ?><p>No projects match your filters.</p><?php endif; ?>
                <div class="wiki-chapters">
                    <?php foreach ($model['rows'] as $entry): ?>
                        <a class="wiki-chapter project-catalog__row" href="<?= $escape($projectUrl($entry['slug'], $filters)) ?>">
                            <?php $renderIcon($entry); ?>
                            <div class="project-catalog__row-text">
                                <div class="project-catalog__title">
                                    <h3><?= $escape($entry['name']) ?></h3>
                                    <div class="project-catalog__tags">
                                        <?php if ($entry['category'] !== ''): ?><span class="project-catalog__tag"><?= $escape($entry['category']) ?></span><?php endif; ?>
                                        <?php $renderStatus($entry); ?>
                                    </div>
                                </div>
                                <?php if ($entry['summary'] !== ''): ?><p><?= $escape($entry['summary']) ?></p><?php endif; ?>
                            </div>
                            <span class="wiki-chapter-arrow" aria-hidden="true">↗</span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </section>
        </div>
    </div>
    <?php else: ?>
        <?php
        $overviewUrl = $projectUrl($project['slug'], $filters);
        $versionsUrl = $projectUrl($project['slug'], ['tab' => 'versions'] + $filters);
        $versionQuery = ['tab' => 'versions'] + $filters + ($model['channel'] !== '' ? ['channel' => $model['channel']] : []);
        ?>
        <div class="wiki-topline">
            <nav aria-label="Breadcrumb"><a href="<?= $escape($catalogUrl) ?>"><?= $filters === [] ? 'Projects' : 'Project results' ?></a><span aria-hidden="true">/</span><span aria-current="page"><?= $escape($project['name']) ?></span></nav>
        </div>
        <header class="project-catalog__identity">
            <?php $renderIcon($project); ?>
            <div class="project-catalog__identity-text">
                <h1><?= $escape($project['name']) ?></h1>
                <div class="project-catalog__tags">
                    <?php if ($project['category'] !== ''): ?><span class="project-catalog__tag"><?= $escape($project['category']) ?></span><?php endif; ?>
                    <?php $renderStatus($project); ?>
                </div>
                <?php if ($project['summary'] !== ''): ?><p><?= $escape($project['summary']) ?></p><?php endif; ?>
            </div>
            <?php if ($latest !== null): ?>
                <div class="project-catalog__cta">
                    <?php $renderDownload($latest, true); ?>
                    <small><?= $escape($latest['version']) ?><?php if ($latest['date'] !== ''): ?> · <time datetime="<?= $escape(str_replace(' ', 'T', $latest['date'])) ?>"><?= $escape(substr($latest['date'], 0, 10)) ?></time><?php endif; ?></small>
                </div>
            <?php endif; ?>
        </header>
        <nav class="project-catalog__tabs" aria-label="Project sections">
            <a href="<?= $escape($overviewUrl) ?>"<?= !$versions ? ' aria-current="page"' : '' ?>>Description</a>
            <?php if ($builds !== null): ?><a href="<?= $escape($versionsUrl) ?>"<?= $versions ? ' aria-current="page"' : '' ?>>Versions</a><?php endif; ?>
        </nav>
        <div class="project-catalog__layout project-catalog__layout--detail">
            <section class="wiki-article project-catalog__content">
                <?php if ($versions && $builds !== null): ?>
                    <h2 class="wiki-sr-only">Versions</h2>
                    <?php if ($builds['restricted']): ?>
                        <p>Sign in to see versions and downloads for this project.</p>
                        <a class="project-catalog__button" href="<?= $escape('/index.php?' . http_build_query(['route' => '/admin/login', 'next' => $versionsUrl])) ?>">Sign in</a>
                    <?php else: ?>
                        <nav class="project-catalog__channels" aria-label="Release channels">
                            <?php foreach (['' => 'All channels'] + $model['channels'] as $channel => $label): ?>
                                <a href="<?= $escape($channel === '' ? $versionsUrl : $projectUrl($project['slug'], ['tab' => 'versions', 'channel' => $channel] + $filters)) ?>"<?= $model['channel'] === $channel ? ' aria-current="page"' : '' ?>><?= $escape($label) ?></a>
                            <?php endforeach; ?>
                        </nav>
                        <?php if ($builds['rows'] === []): ?><p>No versions on this page.</p><?php endif; ?>
                        <?php foreach ($builds['rows'] as $release) { $renderVersion($release); } ?>
                        <?php if ($model['page'] > 1 || $builds['total'] > 12): ?>
                            <nav class="project-catalog__actions project-catalog__pager" aria-label="Versions pagination">
                                <?php if ($model['page'] > 1): ?><a href="<?= $escape($projectUrl($project['slug'], $versionQuery + ['page' => $model['page'] - 1])) ?>">← Previous</a><?php endif; ?>
                                <span>Page <?= $escape($model['page']) ?></span>
                                <?php if ($model['page'] * 12 < $builds['total'] && $model['page'] < 10000): ?><a href="<?= $escape($projectUrl($project['slug'], $versionQuery + ['page' => $model['page'] + 1])) ?>">Next →</a><?php endif; ?>
                            </nav>
                        <?php endif; ?>
                    <?php endif; ?>
                <?php else: ?>
                    <h2 class="wiki-sr-only">Description</h2>
                    <?php if (!empty($project['documentation'])): ?>
                        <nav class="project-catalog__documentation" aria-label="Documentation">
                            <strong>Documentation:</strong>
                            <?php foreach ($project['documentation'] as $language): ?>
                                <a href="<?= $escape($language['href']) ?>" lang="<?= $escape($language['code']) ?>" hreflang="<?= $escape($language['code']) ?>"><?= $escape($language['label']) ?> (<?= $escape(strtoupper($language['code'])) ?>)</a>
                            <?php endforeach; ?>
                        </nav>
                    <?php endif; ?>
                    <?php if ($project['description'] !== ''): ?>
                        <div class="wiki-prose"><?php $this->render_rich_content($project['description'], $project['format']); ?></div>
                    <?php elseif ($project['summary'] === ''): ?>
                        <p>A description has yet to be published.</p>
                    <?php else: ?>
                        <p><?= $escape($project['summary']) ?></p>
                    <?php endif; ?>
                <?php endif; ?>
            </section>
            <aside class="project-catalog__sidebar" aria-label="Project resources">
                <?php if (!empty($model['quick_links'])): ?>
                    <nav class="wiki-sidebar project-catalog__panel project-catalog__links" aria-label="Quick links">
                        <h2>Quick links</h2>
                        <?php foreach ($model['quick_links'] as $link): ?>
                            <a href="<?= $escape($link['href']) ?>"><?= $escape($link['label']) ?><span aria-hidden="true">→</span></a>
                        <?php endforeach; ?>
                    </nav>
                <?php endif; ?>
                <?php
                $recent = !$versions ? array_slice($builds['rows'] ?? [], 0, 2) : [];
                $snapshot = !$versions ? ($model['recent_builds']['snapshot'] ?? null) : null;
                $lastBuild = !$versions ? ($model['recent_builds']['latest'] ?? null) : null;
                $hasBuilds = $recent !== [] || $snapshot !== null || $lastBuild !== null;
                $buildExplorer = $builds['href'] ?? '';
                if ($hasBuilds && $buildExplorer === '') {
                    $buildExplorer = '/builds/' . rawurlencode($project['slug']) . '/explore';
                }
                ?>
                <?php if ($hasBuilds): ?>
                    <section class="wiki-sidebar project-catalog__panel" aria-label="Recent builds">
                        <?php if ($recent !== []): ?>
                            <h2><?= count($recent) === 1 ? 'Latest release' : 'Latest releases' ?></h2>
                            <?php foreach ($recent as $release) { $renderVersion($release, true); } ?>
                        <?php endif; ?>
                        <?php if ($snapshot !== null) { $renderRecentBuild('Latest snapshot', $snapshot); } ?>
                        <?php if ($lastBuild !== null) { $renderRecentBuild('Latest build', $lastBuild, true); } ?>
                        <?php if ($buildExplorer !== ''): ?><a class="project-catalog__all-builds" href="<?= $escape($buildExplorer) ?>">Choose a build in Build Explorer <span aria-hidden="true">→</span></a><?php endif; ?>
                    </section>
                <?php endif; ?>
                <?php if ($model['links'] !== [] || (!$hasBuilds && $buildExplorer !== '')): ?>
                    <nav class="wiki-sidebar project-catalog__panel project-catalog__links" aria-label="Project links">
                        <h2>Links</h2>
                        <?php foreach ($model['links'] as $link): ?>
                            <a href="<?= $escape($link['href']) ?>"><?= $escape($link['label']) ?><span aria-hidden="true">↗</span></a>
                        <?php endforeach; ?>
                        <?php if (!$hasBuilds && $buildExplorer !== ''): ?><a href="<?= $escape($buildExplorer) ?>">Build Explorer<span aria-hidden="true">↗</span></a><?php endif; ?>
                    </nav>
                <?php endif; ?>
            </aside>
        </div>
    <?php endif; ?>
</div>
<?php if ($project !== [] && ($latest !== null || !empty($builds['rows']))) { \SyntaxDevTeam\Cms\Templates\Shared\BuildDownloadDialog::render(); } ?>
