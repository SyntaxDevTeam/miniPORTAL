<?php

declare(strict_types=1);

$members = $model['members'] ?? [];
$member = $model['member'] ?? [];
$safeHref = static fn (string $href): string
    => preg_match('~^(?:https?://|mailto:|/(?!/))~i', trim($href)) === 1 ? trim($href) : '';
$initials = static function (string $name): string {
    $parts = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: ['?'];
    $letters = mb_substr($parts[0], 0, 1) . (count($parts) > 1 ? mb_substr($parts[count($parts) - 1], 0, 1) : '');

    return mb_strtoupper($letters);
};
$renderAvatar = static function (string $name, string $avatar) use ($escape, $safeHref, $initials): void {
    $avatar = preg_match('~^(?:https?://|/(?!/))~i', $avatar) === 1 ? $safeHref($avatar) : '';
    ?>
    <span class="project-catalog__icon team-directory__avatar" aria-hidden="true">
        <?php if ($avatar !== ''): ?>
            <img src="<?= $escape($avatar) ?>" alt="" width="72" height="72" loading="lazy" decoding="async">
        <?php else: ?>
            <?= $escape($initials($name)) ?>
        <?php endif; ?>
    </span>
    <?php
};
$renderTags = static function (array $tags, int $limit = 0) use ($escape): void {
    $shown = $limit > 0 ? array_slice($tags, 0, $limit) : $tags;
    foreach ($shown as $tag) {
        ?><span class="project-catalog__tag"><?= $escape((string) $tag) ?></span><?php
    }
    if ($limit > 0 && count($tags) > $limit) {
        ?><span class="team-directory__more">+<?= $escape(count($tags) - $limit) ?></span><?php
    }
};
?>
<div class="wiki-v2 container project-catalog team-directory" lang="en">
    <?php if ($member === []): ?>
    <div class="wiki-directory">
        <header class="wiki-directory-hero">
            <span class="wiki-eyebrow">THE TEAM</span>
            <h1>The people.<br><span>Behind the projects.</span></h1>
            <p>Developers, maintainers and community support building SyntaxDevTeam plugins, modules and tools.</p>
        </header>
        <section class="wiki-main" aria-labelledby="team-results">
            <div class="wiki-chapter-heading project-catalog__results-heading">
                <h2 id="team-results">Team members</h2>
                <span><?= count($members) ?> <?= count($members) === 1 ? 'member' : 'members' ?></span>
            </div>
            <?php if ($members === []): ?><p>The public team list is empty for now.</p><?php endif; ?>
            <div class="wiki-chapters team-directory__list">
                <?php foreach ($members as $entry): ?>
                    <a class="wiki-chapter project-catalog__row" href="<?= $escape('/team/member/' . rawurlencode((string) $entry['slug'])) ?>">
                        <?php $renderAvatar((string) $entry['name'], (string) $entry['avatar']); ?>
                        <div class="project-catalog__row-text">
                            <div class="project-catalog__title">
                                <h3><?= $escape((string) $entry['name']) ?></h3>
                                <?php if ($entry['role'] !== ''): ?><span class="team-directory__role"><?= $escape((string) $entry['role']) ?></span><?php endif; ?>
                            </div>
                            <?php if ($entry['summary'] !== ''): ?><p><?= $escape((string) $entry['summary']) ?></p><?php endif; ?>
                            <?php if ($entry['tags'] !== []): ?><div class="project-catalog__tags team-directory__tags"><?php $renderTags($entry['tags'], 4); ?></div><?php endif; ?>
                        </div>
                        <span class="wiki-chapter-arrow" aria-hidden="true">↗</span>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
    </div>
    <?php else: ?>
        <?php
        $actions = array_values(array_filter(
            array_map(static fn (array $action): array => ['href' => $safeHref((string) ($action['href'] ?? '')), 'label' => trim((string) ($action['label'] ?? '')), 'variant' => (string) ($action['variant'] ?? '')], $member['actions'] ?? []),
            static fn (array $action): bool => $action['href'] !== '' && $action['label'] !== ''
        ));
        $email = trim((string) ($member['contact_email'] ?? ''));
        $discord = trim((string) ($member['contact_discord'] ?? ''));
        $bio = trim((string) ($member['bio'] ?? ''));
        ?>
        <div class="wiki-topline">
            <nav aria-label="Breadcrumb"><a href="/team">Team</a><span aria-hidden="true">/</span><span aria-current="page"><?= $escape((string) $member['name']) ?></span></nav>
        </div>
        <header class="project-catalog__identity">
            <?php $renderAvatar((string) $member['name'], (string) ($member['avatar_url'] ?? '')); ?>
            <div class="project-catalog__identity-text">
                <h1><?= $escape((string) $member['name']) ?></h1>
                <div class="project-catalog__tags">
                    <?php if ($member['role'] !== ''): ?><span class="team-directory__role"><?= $escape((string) $member['role']) ?></span><?php endif; ?>
                    <?php $renderTags($member['tags'] ?? []); ?>
                </div>
            </div>
            <?php if ($actions !== []): ?>
                <div class="project-catalog__cta team-directory__cta">
                    <?php foreach ($actions as $action): ?>
                        <a class="project-catalog__button<?= $action['variant'] === 'secondary' ? ' team-directory__button--secondary' : '' ?>" href="<?= $escape($action['href']) ?>"><?= $escape($action['label']) ?></a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </header>
        <div class="project-catalog__layout project-catalog__layout--detail">
            <section class="wiki-article project-catalog__content team-directory__content">
                <h2>About</h2>
                <?php if ($bio !== ''): ?>
                    <div class="wiki-prose"><p><?= nl2br($escape($bio), false) ?></p></div>
                <?php else: ?>
                    <p>This member has not published a bio yet.</p>
                <?php endif; ?>
                <?php if (!empty($member['work'])): ?>
                    <h2>How I work</h2>
                    <ul class="team-directory__work">
                        <?php foreach ($member['work'] as $item): ?><li><?= $escape((string) $item) ?></li><?php endforeach; ?>
                    </ul>
                <?php endif; ?>
                <?php if (!empty($member['skills'])): ?>
                    <h2>Skills</h2>
                    <div class="team-directory__skills">
                        <?php foreach ($member['skills'] as $skill): ?>
                            <?php
                            $level = trim((string) ($skill['level'] ?? ''));
                            $percent = max(0, min(100, (int) ($skill['percent'] ?? 0)));
                            if (preg_match('/^(\d{1,3})\s*%?$/u', $level, $match) === 1) {
                                $percent = max(0, min(100, (int) $match[1]));
                                $level = $percent . '%';
                            }
                            ?>
                            <div class="team-directory__skill">
                                <div><strong><?= $escape((string) $skill['name']) ?></strong><span><?= $escape($level !== '' ? $level : $percent . '%') ?></span></div>
                                <meter min="0" max="100" value="<?= $escape($percent) ?>"><?= $escape($percent) ?>%</meter>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <?php if (!empty($member['projects'])): ?>
                    <h2>Recent projects</h2>
                    <div class="team-directory__projects">
                        <?php foreach ($member['projects'] as $project): ?>
                            <article class="project-catalog__version">
                                <div>
                                    <h3><?= $escape((string) $project['title']) ?></h3>
                                    <?php if (($project['description'] ?? '') !== ''): ?><div class="project-catalog__meta"><span><?= $escape((string) $project['description']) ?></span></div><?php endif; ?>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
            <aside class="project-catalog__sidebar" aria-label="Member details">
                <?php if ($email !== '' || $discord !== ''): ?>
                    <section class="wiki-sidebar project-catalog__panel project-catalog__links">
                        <h2>Contact</h2>
                        <?php if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) !== false): ?>
                            <a href="<?= $escape('mailto:' . $email) ?>">Email<span aria-hidden="true">↗</span></a>
                        <?php endif; ?>
                        <?php if ($discord !== '' && preg_match('~^https://(?:www\.)?discord(?:app)?\.(?:com|gg)/~i', $discord) === 1): ?>
                            <a href="<?= $escape($discord) ?>">Discord<span aria-hidden="true">↗</span></a>
                        <?php elseif ($discord !== ''): ?>
                            <p class="team-directory__contact"><span>Discord</span><strong><?= $escape($discord) ?></strong></p>
                        <?php endif; ?>
                    </section>
                <?php endif; ?>
                <nav class="wiki-sidebar project-catalog__panel project-catalog__links" aria-label="Team links">
                    <h2>Team</h2>
                    <a href="/team">All members<span aria-hidden="true">→</span></a>
                    <a href="/projects">Projects<span aria-hidden="true">→</span></a>
                </nav>
            </aside>
        </div>
    <?php endif; ?>
</div>
