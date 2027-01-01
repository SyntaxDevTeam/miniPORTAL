<?php

declare(strict_types=1);

$view = $model['view'];
$tabs = $model['tabs'] ?? [];
$alert = $model['alert'] ?? null;
$renderAlert = function () use ($alert): void {
    if ($alert !== null) {
        $this->render_alert($alert['message'], $alert['variant']);
    }
};
$languageSelect = static function (string $id) use ($escape, $model): void {
    ?>
    <label for="<?= $escape($id) ?>">Translate into</label>
    <select class="form-select" id="<?= $escape($id) ?>" name="target_language">
        <?php foreach ($model['languages'] as $code => $label): ?><option value="<?= $escape($code) ?>"<?= $code === $model['language'] ? ' selected' : '' ?>><?= $escape($label) ?></option><?php endforeach; ?>
    </select>
    <?php
};
?>
<div class="wiki-v2 container project-catalog translation-center" lang="en">
    <?php if ($tabs !== []): ?>
    <div class="wiki-directory">
        <header class="wiki-directory-hero">
            <span class="wiki-eyebrow">THE TRANSLATION WORKSHOP</span>
            <h1>Translate plugins.<br><span>Line by line.</span></h1>
            <p>This tool helps you translate message files for plugins. We built it for SyntaxDevTeam projects, but it works great with all kinds of YAML language files.</p>
            <p>Just choose: add your own file, or use one from our library. Library files come straight from the project’s code on GitHub and open in the editor.</p>
        </header>
        <nav class="project-catalog__tabs" aria-label="Translation tools">
            <?php foreach ($tabs as $tab): ?><a href="<?= $escape($tab['href']) ?>"<?= $tab['active'] ? ' aria-current="page"' : '' ?>><?= $escape($tab['label']) ?></a><?php endforeach; ?>
        </nav>
        <?php $renderAlert(); ?>
        <?php if ($view === 'start'): ?>
            <?php $source = $model['source']; ?>
            <div class="translation-center__choices">
                <section class="wiki-article translation-center__choice" id="library" aria-labelledby="library-title">
                    <span class="wiki-eyebrow">OPTION 1</span>
                    <h2 id="library-title">Use a file from our library</h2>
                    <p>Pick a project. We load its language files from GitHub, so you always start with the current text.</p>
                    <?php if ($model['projects'] === []): ?><p>No project has language files yet. You can still add your own file.</p><?php endif; ?>
                    <nav class="project-catalog__channels translation-center__projects" aria-label="Project source">
                        <?php foreach ($model['projects'] as $project): ?><a href="<?= $escape($project['href']) ?>"<?= $project['active'] ? ' aria-current="true"' : '' ?>><?= $escape($project['name']) ?></a><?php endforeach; ?>
                    </nav>
                    <?php if ($source !== null): ?>
                        <p class="translation-center__origin"><strong><?= $escape($source['name']) ?></strong> · branch <?= $escape($source['reference']) ?> · <a href="<?= $escape($source['href']) ?>">View on GitHub</a></p>
                        <?php if ($source['message'] !== ''): ?>
                            <?php $this->render_alert($source['message'], 'warning'); ?>
                        <?php else: ?>
                            <form class="translation-center__form" action="/translations/open" method="post">
                                <?php $this->csrf_field($model['csrf']); ?>
                                <input type="hidden" name="source_project" value="<?= $escape($source['id']) ?>">
                                <label for="source-file">Original file</label>
                                <select class="form-select" id="source-file" name="source_file" required>
                                    <?php foreach ($source['files'] as $file): ?><option value="<?= $escape($file['key']) ?>"<?= $file['key'] === $source['selected'] ? ' selected' : '' ?>><?= $escape($file['label']) ?></option><?php endforeach; ?>
                                </select>
                                <?php $languageSelect('source-language'); ?>
                                <button class="project-catalog__button" type="submit">Open source in editor</button>
                            </form>
                        <?php endif; ?>
                    <?php endif; ?>
                </section>
                <section class="wiki-article translation-center__choice" id="upload" aria-labelledby="upload-title">
                    <span class="wiki-eyebrow">OPTION 2</span>
                    <h2 id="upload-title">Add your own file</h2>
                    <p>Translate any plugin or bot. Choose a .yml or .yaml language file, up to 256 KB.</p>
                    <form class="translation-center__form" action="/translations/open" method="post" enctype="multipart/form-data">
                        <?php $this->csrf_field($model['csrf']); ?>
                        <label for="yaml-file">YAML file</label>
                        <input class="form-control" type="file" id="yaml-file" name="yaml_file" required accept=".yml,.yaml,text/yaml,text/x-yaml,text/plain">
                        <?php $languageSelect('upload-language'); ?>
                        <button class="project-catalog__button" type="submit">Open editor</button>
                    </form>
                </section>
            </div>
            <ol class="translation-center__steps" aria-label="How it works">
                <li><h3>Choose a file</h3><p>From our library or from your computer. Sign in to start.</p></li>
                <li><h3>Translate</h3><p><?= $model['suggestions'] ? 'Google Translate suggests a text for each line. You decide what to keep.' : 'The original and your translation are side by side.' ?></p></li>
                <li><h3>Get the result</h3><p>Download the file, save a draft, or send a SyntaxDevTeam translation to us for review.</p></li>
            </ol>
            <p class="translation-center__note">Keys, numbers and switches stay the same. Comments are not kept, and spacing is rebuilt in the new file.<?php if ($model['suggestions']): ?> Suggestions send the original lines to Google Translate. For your own files they stay off until you turn them on.<?php endif; ?></p>
        <?php elseif ($view === 'catalog'): ?>
            <div class="wiki-chapter-heading"><h2>Browse translations</h2><span><?= count($model['projects']) ?> <?= count($model['projects']) === 1 ? 'project' : 'projects' ?></span></div>
            <div class="wiki-chapters">
                <?php foreach ($model['projects'] as $project): ?>
                    <a class="wiki-chapter project-catalog__row" href="<?= $escape($project['href']) ?>">
                        <span class="project-catalog__icon" aria-hidden="true"><?= $escape(mb_strtoupper(mb_substr($project['name'], 0, 1))) ?></span>
                        <div class="project-catalog__row-text"><h3><?= $escape($project['name']) ?></h3><p><?= $escape($project['files']) ?> ready <?= $project['files'] === 1 ? 'file' : 'files' ?></p></div>
                        <span class="wiki-chapter-arrow"><span class="wiki-sr-only">Open translations</span><span aria-hidden="true">↗</span></span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <section class="wiki-article translation-center__body"><?php ($model['body'])(); ?></section>
        <?php endif; ?>
    </div>
    <?php else: ?>
        <div class="wiki-topline">
            <nav aria-label="Breadcrumb"><a href="/translations">Translations</a><span aria-hidden="true">/</span><span aria-current="page"><?= $escape($model['title']) ?></span></nav>
        </div>
        <header class="project-catalog__identity">
            <div class="project-catalog__identity-text">
                <h1><?= $escape($model['title']) ?></h1>
                <?php if ($model['tags'] !== []): ?><div class="project-catalog__tags"><?php foreach ($model['tags'] as $tag): ?><span class="project-catalog__tag"><?= $escape($tag) ?></span><?php endforeach; ?></div><?php endif; ?>
                <p><?= $escape($model['lead']) ?></p>
            </div>
        </header>
        <?php $renderAlert(); ?>
        <section class="wiki-article translation-center__body"><?php ($model['body'])(); ?></section>
    <?php endif; ?>
</div>
