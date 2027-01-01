<?php
declare(strict_types=1);
/**
 * Role generator workspace (RoleGeneratorThemeInterface, docs/ROLE_GENERATOR.md).
 * Server HTML is the English fallback; role-generator.js translates it (pl/en) and does the work.
 * @var array<string, mixed> $model
 * @var callable(mixed): string $escape
 */
$config = [
    'catalogs' => $model['catalogs'] ?? [],
    'project' => (string) ($model['project'] ?? ''),
    'version' => (string) ($model['version'] ?? ''),
    'api' => $model['api'] ?? [],
    'hosts' => $model['url_hosts'] ?? [],
];
$hasCatalogs = ($model['catalogs'] ?? []) !== [];
?>
<div class="rg" id="role-generator" lang="en" data-config="<?= $escape(json_encode($config, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) ?>">
    <header class="rg-hero">
        <div>
            <small class="rg-eyebrow" id="rg-eyebrow">SyntaxDevTeam · LuckPerms</small>
            <h1 data-i18n="title">Role generator</h1>
            <p data-i18n="lead">Pick what each rank of your server may do in a SyntaxDevTeam plugin. You get the LuckPerms commands for your groups, and for FoundationX also a ready roles.yml.</p>
        </div>
        <div class="rg-lang" role="group" aria-label="Language">
            <button type="button" data-lang="en" lang="en" aria-pressed="true">EN</button>
            <button type="button" data-lang="pl" lang="pl" aria-pressed="false">PL</button>
        </div>
    </header>

    <noscript><p class="rg-notice is-error">The role generator needs JavaScript. Nothing you do here leaves your browser.</p></noscript>

    <ol class="rg-steps" aria-label="Steps">
        <li><span>1</span><b data-i18n="step1">Choose the plugin and its version</b></li>
        <li><span>2</span><b data-i18n="step2">Tick permissions for each role</b></li>
        <li><span>3</span><b data-i18n="step3">Copy the commands for your server</b></li>
    </ol>

    <section class="rg-card" aria-labelledby="rg-source-title">
        <h2 id="rg-source-title"><span>1</span> <b data-i18n="source.title">Permission catalog</b></h2>
        <p class="rg-hint" data-i18n="source.hint">The catalog lists every permission of one plugin version. Pick a plugin and version, or load permissions.json from a file or a link.</p>
        <div class="rg-source">
            <div class="rg-field">
                <label for="rg-version" data-i18n="source.published">Plugin and version</label>
                <select id="rg-version" <?= $hasCatalogs ? '' : 'disabled' ?>>
                    <?php if (!$hasCatalogs): ?><option value="" data-i18n="source.none">No published catalogs yet</option><?php endif; ?>
                    <?php foreach ($model['catalogs'] ?? [] as $entry): ?>
                        <optgroup label="<?= $escape($entry['name'] ?? $entry['project']) ?>">
                            <?php foreach ($entry['versions'] as $index => $version): ?>
                                <option value="<?= $escape($entry['project'] . '|' . $version['version']) ?>"><?= $escape(($entry['name'] ?? $entry['project']) . ' ' . $version['version']) ?><?= $index === 0 ? ' ★' : '' ?></option>
                            <?php endforeach; ?>
                        </optgroup>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="rg-field">
                <label for="rg-catalog-file" data-i18n="source.file">permissions.json file</label>
                <input type="file" id="rg-catalog-file" accept=".json,application/json">
            </div>
            <form class="rg-field rg-url" id="rg-url-form">
                <label for="rg-catalog-url" data-i18n="source.url">Link to permissions.json</label>
                <div class="rg-inline">
                    <input type="url" id="rg-catalog-url" inputmode="url" placeholder="https://github.com/…/permissions.json">
                    <button type="submit" class="rg-button" data-i18n="source.load">Load</button>
                </div>
                <details class="rg-hosts"><summary data-i18n="source.hosts">Allowed hosts</summary><small class="rg-hint"><?= $escape(implode(', ', $config['hosts'])) ?></small></details>
            </form>
        </div>
        <p class="rg-status" id="rg-catalog-status" role="status" aria-live="polite"></p>
        <p class="rg-project" id="rg-project" hidden><img alt="" hidden><a href="#"></a></p>
        <div class="rg-server" id="rg-server" hidden>
            <h3 data-i18n="server.title">Plugins on the server</h3>
            <ul class="rg-server-list" id="rg-server-list"></ul>
            <select id="rg-server-add" aria-label="Add a plugin"></select>
            <p class="rg-hint" data-i18n="server.hint">Roles are shared by every plugin (the same LuckPerms groups); each plugin has its own permission table. The result has the commands for all of them.</p>
        </div>
        <div class="rg-upgrade" id="rg-upgrade" role="status" hidden>
            <p></p>
            <ul></ul>
            <div class="rg-actions">
                <button class="rg-button is-ghost is-small" type="button" id="rg-prune" data-i18n="upgrade.prune" hidden>Remove entries of removed permissions</button>
                <button class="rg-button is-ghost is-small" type="button" id="rg-upgrade-close" data-i18n="upgrade.close">Got it</button>
            </div>
        </div>
    </section>

    <section class="rg-card" id="rg-roles-card" aria-labelledby="rg-roles-title" hidden>
        <h2 id="rg-roles-title"><span>2</span> <b data-i18n="roles.title">Roles</b></h2>
        <p class="rg-hint" data-i18n="roles.hint">A role is a bundle of permissions. "Builds on" copies another role first; then the role's own ticks apply. Start from the ready roles or add your own.</p>
        <div class="rg-toolbar">
            <form class="rg-inline" id="rg-add-form">
                <label class="visually-hidden" for="rg-new-role" data-i18n="roles.new_label">New role name</label>
                <input id="rg-new-role" maxlength="32" pattern="[a-z0-9_\-]{1,32}" placeholder="vip" autocomplete="off">
                <button class="rg-button" type="submit" data-i18n="roles.add">Add role</button>
            </form>
            <label class="rg-button is-ghost rg-file-button" id="rg-roles-import">
                <span data-i18n="roles.import">Open roles.yml</span>
                <input type="file" id="rg-roles-file" accept=".yml,.yaml,text/yaml,text/plain">
            </label>
            <button class="rg-button is-ghost" type="button" id="rg-reset" data-i18n="roles.reset">Start again from the ready roles</button>
        </div>
        <p class="rg-status" id="rg-roles-status" role="status" aria-live="polite"></p>
        <div class="rg-role-cards" id="rg-role-cards"></div>
        <div class="rg-problems" id="rg-problems" hidden>
            <h3 data-i18n="problems.title">Things to check</h3>
            <ul></ul>
        </div>
    </section>

    <section class="rg-card" id="rg-matrix-card" aria-labelledby="rg-matrix-title" hidden>
        <h2 id="rg-matrix-title"><span>2</span> <b data-i18n="matrix.title">Permissions</b></h2>
        <div class="rg-toolbar">
            <label class="visually-hidden" for="rg-search" data-i18n="matrix.search">Search permissions</label>
            <input type="search" id="rg-search" placeholder="home, /tp, economy…" data-i18n-placeholder="matrix.search_placeholder">
            <label class="visually-hidden" for="rg-filter" data-i18n="matrix.filter">Show</label>
            <select id="rg-filter">
                <option value="all" data-i18n="filter.all">All permissions</option>
                <option value="granted" data-i18n="filter.granted">Granted by some role</option>
                <option value="op" data-i18n="filter.op">Operators only by default</option>
                <option value="defaults" data-i18n="filter.defaults">Every player by default</option>
                <option value="new" data-i18n="filter.new">New in this version</option>
            </select>
            <button class="rg-button is-ghost" type="button" id="rg-expand" data-i18n="matrix.expand">Open all categories</button>
        </div>
        <ul class="rg-legend" aria-label="Legend">
            <li><i class="rg-cell is-own" aria-hidden="true">✓</i> <span data-i18n="legend.own">granted by this role</span></li>
            <li><i class="rg-cell is-inherited" aria-hidden="true">✓</i> <span data-i18n="legend.inherited">comes from the role it builds on</span></li>
            <li><i class="rg-cell is-removed" aria-hidden="true">✕</i> <span data-i18n="legend.removed">taken away by this role</span></li>
            <li><i class="rg-cell" aria-hidden="true"></i> <span data-i18n="legend.none">not granted</span></li>
            <li><b class="rg-default is-all" data-i18n="default.all">all</b> <span data-i18n="legend.all">every player has it unless a role takes it away</span></li>
            <li><b class="rg-default is-op" data-i18n="default.op">op</b> <span data-i18n="legend.op">operators only unless a role grants it</span></li>
            <li id="rg-legend-new" hidden><b class="rg-new" data-i18n="badge.new">new</b> <span data-i18n="legend.new">new in this version of the plugin</span></li>
        </ul>
        <div class="rg-matrix-wrap" id="rg-matrix"></div>
    </section>

    <section class="rg-card" id="rg-output-card" aria-labelledby="rg-output-title" hidden>
        <h2 id="rg-output-title"><span>3</span> <b data-i18n="output.title">Result</b></h2>
        <div class="rg-output" id="rg-output">
            <div id="rg-yml-box">
                <div id="rg-yml-list"></div>
            </div>
            <div>
                <h3 data-i18n="output.lp_title">LuckPerms commands</h3>
                <p class="rg-hint" data-i18n="output.lp_hint">Run them in the server console. Each gives one group its role; set the group name of each role in its card above (empty = skip).</p>
                <label class="rg-check"><input type="checkbox" id="rg-create-groups"> <span data-i18n="output.create_groups">Also create the groups (lp creategroup)</span></label>
                <div class="rg-actions">
                    <button class="rg-button is-ghost" type="button" data-copy="rg-lp" data-i18n="output.copy">Copy</button>
                </div>
                <pre class="rg-code" id="rg-lp" tabindex="0"></pre>
                <ul class="rg-notes" id="rg-lp-notes" hidden></ul>
            </div>
        </div>
        <p class="rg-hint" data-i18n="output.private">Everything happens in your browser; your roles are kept only in this browser's storage.</p>
    </section>
</div>
