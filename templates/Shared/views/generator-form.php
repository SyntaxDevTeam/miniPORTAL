<?php
declare(strict_types=1);
/**
 * Generator form with live preview. Data-only model, see docs/PLUGIN_GENERATOR.md 7.5.
 * @var array<string, mixed> $model
 * @var callable(mixed): string $escape
 */
$values = (array) ($model['values'] ?? []);
$selected = (array) ($values['options'] ?? []);
$errors = (array) ($model['errors'] ?? []);
$versions = (array) ($model['versions'] ?? []);
$disabled = !empty($model['disabled']);
$template = (array) ($model['template'] ?? []);
$options = (array) ($model['options'] ?? []);
$platformOptions = array_filter($options, static fn (array $option): bool => str_starts_with($option['id'], 'platform.'));
$featureOptions = array_diff_key($options, $platformOptions);
$field = static fn (string $key): string => 'gen-' . preg_replace('~[^a-z0-9]+~', '-', strtolower($key));
$error = static function (string $key) use ($errors, $escape, $field): string {
    return isset($errors[$key]) ? '<small class="gen-error" id="' . $escape($field($key)) . '-error">' . $escape($errors[$key]) . '</small>' : '';
};
$described = static fn (string $key, bool $hint = true): string =>
    ' aria-describedby="' . trim(($hint ? $field($key) . '-hint ' : '') . (isset($errors[$key]) ? $field($key) . '-error' : '')) . '"'
    . (isset($errors[$key]) ? ' aria-invalid="true"' : '');
$help = static fn (string $label, string $text): string =>
    '<details class="gen-help"><summary aria-label="' . $escape('Pomoc: ' . $label) . '">?</summary><p>' . $escape($text) . '</p></details>';
$platformNote = static function (array $version): string {
    if ($version['paper_api'] === null) {
        return ' — tylko Spigot';
    }
    $channel = ($version['paper_channel'] ?? '') !== '' ? 'Paper ' . $version['paper_channel'] : '';
    if ($version['spigot_api'] === null) {
        return ' — tylko ' . ($channel !== '' ? $channel : 'Paper');
    }
    return $channel !== '' ? ' — ' . $channel : '';
};
$renderOptions = static function (array $options) use ($escape, $field, $selected, $model): void {
    foreach ($options as $option):
        $id = $field('option-' . $option['id']);
        ?>
        <label class="gen-option" for="<?= $escape($id) ?>">
          <input type="hidden" name="options[<?= $escape($option['id']) ?>]" value="0">
          <input id="<?= $escape($id) ?>" type="checkbox" name="options[<?= $escape($option['id']) ?>]" value="1" data-gen-option="<?= $escape($option['id']) ?>"<?= !empty($selected[$option['id']] ?? $option['default'] ?? false) ? ' checked' : '' ?>>
          <span><strong><?= $escape($option['label']) ?></strong><small><?= $escape($option['help'] ?? '') ?></small><?php if (!empty($option['requires'])): ?><small class="gen-requires" data-gen-requires-note="<?= $escape($option['id']) ?>"><?= $escape('Wymaga ' . implode(', ', array_map(static fn (string $r): string => (string) ($model['option_labels'][$r] ?? $r), $option['requires']))) ?></small><?php endif ?></span>
        </label>
        <?php
    endforeach;
};
$config = [
    'versions' => array_map(static fn (array $v): array => [
        'mc' => $v['mc'], 'java' => $v['java'], 'paper' => $v['paper_api'], 'spigot' => $v['spigot_api'],
        'adventure' => $v['adventure'], 'api' => $v['api_version'], 'channel' => $v['paper_channel'] ?? '', 'folia' => $v['folia'] ?? null,
    ], $versions),
    'platforms' => (array) ($model['platform_options'] ?? []),
    'options' => array_map(static fn (array $o): array => ['id' => $o['id'], 'label' => $o['label'], 'requires' => array_values($o['requires'] ?? [])], (array) ($model['options'] ?? [])),
    'requireAny' => (array) ($model['require_any'] ?? []),
    'packagePrefix' => (string) ($model['package_prefix'] ?? ''),
    'organization' => (string) ($model['organization'] ?? ''),
    'forbidden' => array_values((array) ($model['forbidden_leftovers'] ?? [])),
];
?>
<section class="gen" data-generator='<?= $escape(json_encode($config, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)) ?>'>
  <div class="gen-source">
    <span class="gen-source-icon" aria-hidden="true">⌥</span>
    <div><small>SZABLON</small><strong><?= $escape($template['repository'] ?? '') ?></strong><span><?= $escape(trim('Wersja ' . ($template['version'] ?? '—') . (!empty($template['sha']) ? ' · ' . substr((string) $template['sha'], 0, 7) : ''))) ?></span></div>
    <span class="gen-badge<?= empty($template['verified']) ? ' is-warning' : ' is-success' ?>"><?= $escape($template['status'] ?? (empty($template['verified']) ? 'Niezweryfikowany' : 'Zweryfikowany')) ?></span>
  </div>
  <?php if (($model['notice'] ?? '') !== ''): ?><div class="gen-notice" role="status"><?= $escape($model['notice']) ?></div><?php endif ?>
  <?php if (($model['error'] ?? '') !== ''): ?><div class="gen-notice is-error" role="alert"><?= $escape($model['error']) ?></div><?php endif ?>
  <?php if ($disabled && ($model['disabled_reason'] ?? '') !== ''): ?><div class="gen-notice is-warning" role="status"><?= $escape($model['disabled_reason']) ?></div><?php endif ?>

  <div class="gen-workspace">
    <form class="gen-form" method="post" action="<?= $escape($model['action'] ?? '') ?>" data-generator-form novalidate>
      <input type="hidden" name="_token" value="<?= $escape($model['csrf'] ?? '') ?>">
      <div class="gen-columns">
        <fieldset class="gen-group">
          <legend>Dane pluginu</legend>
          <div class="gen-field">
            <div class="gen-label"><label for="<?= $field('plugin_name') ?>">Nazwa</label><?= $help('Nazwa', 'Nazwa klasy i pluginu: wielka litera na początku, potem litery i cyfry, 3–32 znaki. Z niej powstaje identyfikator (małe litery), nazwy modułów i uprawnienia.') ?></div>
            <input id="<?= $field('plugin_name') ?>" name="plugin_name" value="<?= $escape($values['plugin_name'] ?? '') ?>" required minlength="3" maxlength="32" pattern="[A-Z][A-Za-z0-9]{2,31}" autocomplete="off" spellcheck="false" data-gen-input="name"<?= $described('plugin_name') ?>>
            <small class="gen-hint" id="<?= $field('plugin_name') ?>-hint">Np. GraveDiggerX. Identyfikator: <code data-gen-out="id">—</code></small>
            <?= $error('plugin_name') ?>
          </div>
          <div class="gen-field">
            <div class="gen-label"><label for="<?= $field('plugin_description') ?>">Opis</label><?= $help('Opis', 'Trafia do deskryptorów, README i build.gradle. Znaki specjalne są bezpiecznie escapowane dla każdego typu pliku.') ?></div>
            <textarea id="<?= $field('plugin_description') ?>" name="plugin_description" rows="3" required maxlength="200" data-gen-input="description"<?= $described('plugin_description') ?>><?= $escape($values['plugin_description'] ?? '') ?></textarea>
            <small class="gen-hint" id="<?= $field('plugin_description') ?>-hint"><span data-gen-count>0</span>/200 znaków, bez znaków sterujących.</small>
            <?= $error('plugin_description') ?>
          </div>
          <div class="gen-field">
            <div class="gen-label"><label for="<?= $field('plugin_package') ?>">Pakiet</label><?= $help('Pakiet', 'Pusty: ' . ($model['package_prefix'] ?? '') . '<identyfikator>. Co najmniej dwa segmenty z małych liter, cyfr i _, bez słów kluczowych Javy i Kotlina.') ?></div>
            <input id="<?= $field('plugin_package') ?>" name="plugin_package" value="<?= $escape($values['plugin_package'] ?? '') ?>" maxlength="120" autocomplete="off" spellcheck="false" data-gen-input="package"<?= $described('plugin_package') ?>>
            <small class="gen-hint" id="<?= $field('plugin_package') ?>-hint">Zostaw puste, aby użyć <code data-gen-out="package-default">—</code></small>
            <?= $error('plugin_package') ?>
          </div>
          <div class="gen-field">
            <div class="gen-label"><label for="<?= $field('plugin_version') ?>">Wersja startowa</label><?= $help('Wersja startowa', 'SemVer, np. 0.1.0-DEV. Trafia do gradle.properties i CHANGELOG.md.') ?></div>
            <input id="<?= $field('plugin_version') ?>" name="plugin_version" value="<?= $escape($values['plugin_version'] ?? '0.1.0-DEV') ?>" required maxlength="40" autocomplete="off" spellcheck="false" data-gen-input="version"<?= $described('plugin_version', false) ?>>
            <?= $error('plugin_version') ?>
          </div>
        </fieldset>

        <fieldset class="gen-group">
          <legend>Platforma i repozytorium</legend>
          <div class="gen-range">
            <?php foreach (['mc_min' => 'Minecraft od', 'mc_max' => 'Minecraft do'] as $key => $label): ?>
            <div class="gen-field">
              <div class="gen-label"><label for="<?= $field($key) ?>"><?= $escape($label) ?></label></div>
              <select id="<?= $field($key) ?>" name="<?= $escape($key) ?>" required data-gen-input="<?= $key === 'mc_min' ? 'min' : 'max' ?>"<?= $described($key, false) ?>>
                <?php foreach ($versions as $version): ?><option value="<?= $escape($version['mc']) ?>"<?= ($values[$key] ?? '') === $version['mc'] ? ' selected' : '' ?>><?= $escape($version['mc'] . $platformNote($version)) ?></option><?php endforeach ?>
              </select>
              <?= $error($key) ?>
            </div>
            <?php endforeach ?>
          </div>
          <small class="gen-hint" data-gen-version-note role="status" hidden></small>
          <div class="gen-field">
            <div class="gen-label"><span id="gen-options-label">Platformy</span></div>
            <div class="gen-options" role="group" aria-labelledby="gen-options-label">
              <?php $renderOptions($platformOptions); ?>
            </div>
            <?= $error('options') ?>
          </div>
          <div class="gen-field">
            <div class="gen-label"><label for="<?= $field('repository') ?>">Repozytorium</label><?= $help('Repozytorium', 'Tylko puste repozytoria organizacji albo takie z jednym commitem GitHuba (README, LICENSE, .gitignore). Utwórz je na GitHubie, a lista odświeży się w ciągu minuty.') ?></div>
            <?php if (($model['repositories'] ?? []) === []): ?>
              <p class="gen-empty" id="<?= $field('repository') ?>-hint">Brak pustych repozytoriów w <?= $escape($model['organization'] ?? 'organizacji') ?>. Utwórz repozytorium bez plików albo z samym README.</p>
            <?php else: ?>
              <select id="<?= $field('repository') ?>" name="repository" required data-gen-input="repository"<?= $described('repository') ?>>
                <option value="">Wybierz repozytorium…</option>
                <?php foreach ($model['repositories'] as $repository): ?><option value="<?= $escape($repository['full_name']) ?>"<?= ($values['repository'] ?? '') === $repository['full_name'] ? ' selected' : '' ?>><?= $escape($repository['full_name'] . (($repository['note'] ?? '') !== '' ? ' — ' . $repository['note'] : '')) ?></option><?php endforeach ?>
              </select>
              <small class="gen-hint" id="<?= $field('repository') ?>-hint"><?= $escape($model['repositories_note'] ?? '') ?></small>
            <?php endif ?>
            <?= $error('repository') ?>
          </div>
        </fieldset>
        <?php if ($featureOptions !== [] || !empty($model['supports_commands']) || !empty($model['supports_author'])): ?>
        <fieldset class="gen-group gen-features">
          <legend>Funkcje pluginu</legend>
          <?php if ($featureOptions !== []): ?>
          <div class="gen-field gen-options gen-feature-options"><?php $renderOptions($featureOptions); ?></div>
          <?php endif ?>
          <?php if (!empty($model['supports_author'])): ?>
          <div class="gen-field">
            <div class="gen-label"><label for="<?= $field('author_uuid') ?>">UUID autora</label><?= $help('UUID autora', 'Minecraftowy UUID konta autora. Potrzebny tylko dla opcji Powitanie autora: plugin porównuje z nim UUID wchodzącego gracza i tylko autorowi pokazuje, że serwer używa tego pluginu i jego wersji. UUID nie jest nigdzie wysyłany.') ?></div>
            <input id="<?= $field('author_uuid') ?>" name="author_uuid" value="<?= $escape($values['author_uuid'] ?? '') ?>" maxlength="40" placeholder="248e508c-28de-4a8f-a284-2c73cf917d15" autocomplete="off" spellcheck="false"<?= $described('author_uuid') ?>>
            <small class="gen-hint" id="<?= $field('author_uuid') ?>-hint">Wymagany przy opcji Powitanie autora; z myślnikami lub bez.</small>
            <?= $error('author_uuid') ?>
          </div>
          <?php endif ?>
          <?php if (!empty($model['supports_commands'])): ?>
          <div class="gen-field">
            <div class="gen-label"><label for="<?= $field('plugin_commands') ?>">Własne komendy</label></div>
            <textarea id="<?= $field('plugin_commands') ?>" name="plugin_commands" rows="2" maxlength="512" placeholder="xyz, sprawdz" autocomplete="off" spellcheck="false"<?= $described('plugin_commands') ?>><?= $escape($values['plugin_commands'] ?? '') ?></textarea>
            <small class="gen-hint" id="<?= $field('plugin_commands') ?>-hint">Do 10 nazw, bez ukośnika, rozdzielonych przecinkiem, spacją lub nową linią. Każda dostaje własną klasę, uprawnienie dla operatorów i wpis w liście help. Nazwy komend serwera (np. help, stop, tp) są zastrzeżone.</small>
            <?= $error('plugin_commands') ?>
          </div>
          <?php endif ?>
          <?php if (!empty($model['supports_aliases'])): ?>
          <div class="gen-field">
            <div class="gen-label"><label for="<?= $field('plugin_aliases') ?>">Aliasy komendy głównej</label></div>
            <input id="<?= $field('plugin_aliases') ?>" name="plugin_aliases" value="<?= $escape($values['plugin_aliases'] ?? '') ?>" maxlength="200" placeholder="ax" autocomplete="off" spellcheck="false"<?= $described('plugin_aliases') ?>>
            <small class="gen-hint" id="<?= $field('plugin_aliases') ?>-hint">Do 3 krótszych nazw komendy głównej, np. ax zamiast arenax. Rozdziel je przecinkiem lub spacją.</small>
            <?= $error('plugin_aliases') ?>
          </div>
          <?php endif ?>
        </fieldset>
        <?php endif ?>
      </div>
      <div class="gen-submit">
        <span data-gen-status role="status" aria-live="polite">Uzupełnij dane pluginu.</span>
        <button class="gen-primary" type="submit" data-gen-submit<?= $disabled ? ' disabled' : '' ?>>Wygeneruj plugin</button>
      </div>
    </form>

    <aside class="gen-preview" aria-labelledby="gen-preview-title">
      <div class="gen-preview-heading"><span id="gen-preview-title">PODGLĄD</span><small>Wyliczany z katalogu wersji; serwer sprawdza go ponownie.</small></div>
      <dl class="gen-identity">
        <div><dt>Plugin</dt><dd data-gen-out="name">—</dd></div>
        <div><dt>Pakiet</dt><dd><code data-gen-out="package">—</code></dd></div>
        <div><dt>Repozytorium</dt><dd data-gen-out="repository">—</dd></div>
      </dl>
      <ul class="gen-problems" data-gen-problems aria-live="polite"></ul>
      <dl class="gen-values">
        <div><dt>Java kompilacji</dt><dd data-gen-out="java.release">—</dd></div>
        <div><dt>Java serwera testowego</dt><dd data-gen-out="java.server">—</dd></div>
        <div><dt>Paper API</dt><dd data-gen-out="paper.api">—</dd></div>
        <div><dt>Spigot API</dt><dd data-gen-out="spigot.api">—</dd></div>
        <div><dt>Adventure</dt><dd data-gen-out="adventure.min">—</dd></div>
        <div><dt>api-version</dt><dd data-gen-out="api_version">—</dd></div>
        <div><dt>Obsługiwane wersje</dt><dd data-gen-out="mc.supported">—</dd></div>
      </dl>
      <div class="gen-tree">
        <h3>Struktura repozytorium</h3>
        <ul>
          <?php foreach ((array) ($model['tree'] ?? []) as $node): ?>
          <li class="gen-node<?= str_ends_with($node['path'], '/') ? ' is-dir' : '' ?>" style="--depth:<?= (int) ($node['depth'] ?? 0) ?>" data-gen-path="<?= $escape($node['path']) ?>" data-gen-when="<?= $escape(implode(' ', $node['when'] ?? [])) ?>"<?= isset($node['combos']) ? ' data-gen-combos="' . $escape(implode(' ', $node['combos'])) . '"' : '' ?>><?= $escape($node['path']) ?></li>
          <?php endforeach ?>
        </ul>
      </div>
    </aside>
  </div>

  <?php if (($model['jobs'] ?? []) !== []): ?>
  <section class="gen-jobs" aria-labelledby="gen-jobs-title">
    <h2 id="gen-jobs-title">Ostatnie zadania</h2>
    <ul>
      <?php foreach ($model['jobs'] as $job): ?>
      <li><a href="<?= $escape($job['href']) ?>"><strong><?= $escape($job['title']) ?></strong><span><?= $escape($job['repository']) ?></span></a><span class="gen-badge is-<?= $escape($job['tone'] ?? 'neutral') ?>"><?= $escape($job['status']) ?></span><time datetime="<?= $escape($job['time_iso'] ?? '') ?>"><?= $escape($job['time'] ?? '') ?></time></li>
      <?php endforeach ?>
    </ul>
  </section>
  <?php endif ?>
</section>
