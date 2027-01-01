<?php
declare(strict_types=1);
/**
 * Test form: plugin, what to check, options, start. Works without JavaScript; the script
 * only keeps the summary current.
 * @var array<string, mixed> $model
 * @var callable(mixed): string $escape
 */
$plugin = $model['plugin'];
$form = $model['form'];
$sheet = $model['sheet'];
?>
<div class="gen lab">
  <ol class="lab-steps" aria-label="Kroki kreatora">
    <?php foreach (['Plugin', 'Co sprawdzić', 'Opcje i start'] as $index => $label): $done = $plugin !== '' && $index === 0; $current = $plugin === '' ? $index === 0 : $index > 0; ?>
    <li class="<?= $done ? 'is-done' : ($current ? 'is-current' : '') ?>"><span aria-hidden="true"><?= $done ? '✓' : $index + 1 ?></span><?= $escape($label) ?></li>
    <?php endforeach ?>
  </ol>
  <?php foreach ($model['errors'] as $error): ?><div class="gen-notice is-error" role="alert"><?= $escape($error) ?></div><?php endforeach ?>

  <?php if ($plugin === ''): ?>
  <section class="lab-card">
    <h2>Który plugin chcesz sprawdzić?</h2>
    <?php if ($model['plugins'] === []): ?><p class="gen-empty">Build Explorer nie ma jeszcze żadnego buildu dla Papera.</p><?php endif ?>
    <div class="lab-plugins">
      <?php foreach ($model['plugins'] as $item): ?>
      <a href="<?= $escape($item['href']) ?>"><strong><?= $escape($item['name']) ?></strong><span><?= $escape($item['build']) ?></span><small><?= $escape($item['detail']) ?></small></a>
      <?php endforeach ?>
    </div>
  </section>
  <?php else: ?>
  <form class="gen-workspace" method="post" action="<?= $escape($model['action']) ?>" enctype="multipart/form-data" data-lab-wizard>
    <input type="hidden" name="_token" value="<?= $escape($model['csrf']) ?>">
    <input type="hidden" name="plugin" value="<?= $escape($plugin) ?>">
    <div class="lab-column">
      <section class="lab-card lab-chosen">
        <div><small>TESTOWANY PLUGIN</small><h2><?= $escape($plugin) ?></h2></div>
        <a class="gen-secondary" href="<?= $escape($model['change']) ?>">Zmień plugin</a>
      </section>

      <fieldset class="lab-card">
        <legend>Co sprawdzić?</legend>
        <p class="gen-hint">Możesz zaznaczyć kilka rzeczy. Każda będzie osobnym testem na czystym serwerze, na każdej wybranej wersji.</p>
        <div class="gen-options">
          <label class="gen-option"><input type="checkbox" name="start" value="1" data-lab-title="Start pluginu"<?= $form['start'] ? ' checked' : '' ?>><span><strong>Czy plugin startuje bez błędów</strong><small>Szybkie sprawdzenie nowej wersji gry. Nie sprawdza komend.</small></span></label>
        </div>

        <h3>Pełne testy z graczem</h3>
        <p class="gen-hint">Gracz testowy wchodzi na serwer i pisze komendy. Na wersjach z opisem „tylko start” SyntaxLab sprawdzi sam start.</p>
        <?php if ($model['scenarios'] === []): ?><p class="gen-empty">Ten plugin nie ma jeszcze gotowego scenariusza. Wpisz własne kroki poniżej i zapisz je pod nazwą, a następnym razem wystarczy je zaznaczyć.</p><?php endif ?>
        <div class="gen-options">
          <?php foreach ($model['scenarios'] as $item): ?>
          <label class="gen-option"><input type="checkbox" name="scenarios[]" value="<?= $escape($item['id']) ?>" data-lab-title="<?= $escape($item['title']) ?>"<?= $item['checked'] ? ' checked' : '' ?>><span><strong><?= $escape($item['title']) ?></strong><small><?= $escape($item['detail']) ?></small></span></label>
          <?php endforeach ?>
        </div>

        <details class="lab-more"<?= $form['steps'] !== '' ? ' open' : '' ?>>
          <summary>Własne kroki <small>wpisz komendy, a zobaczysz odpowiedzi pluginu</small></summary>
          <div class="gen-field"><div class="gen-label"><label for="lab-steps">Kroki, każdy w osobnej linii</label></div>
            <textarea id="lab-steps" name="steps" rows="9" spellcheck="false" placeholder="/help&#10;/komenda &lt;gracz&gt;&#10;oczekuj: fragment odpowiedzi"><?= $escape($form['steps']) ?></textarea>
            <span class="gen-hint">Wystarczy sama komenda. Linia „oczekuj: tekst” sprawia, że wynik oceni automat.</span></div>
          <div class="gen-options"><label class="gen-option"><input type="checkbox" name="operator" value="1"<?= $form['operator'] ? ' checked' : '' ?>><span><strong>Gracz jest operatorem</strong><small>Odznacz, aby sprawdzić plugin oczami zwykłego gracza.</small></span></label></div>
          <div class="gen-field"><div class="gen-label"><label for="lab-save">Zapisz te kroki jako scenariusz (opcjonalnie)</label></div>
            <input id="lab-save" name="save_as" maxlength="80" value="<?= $escape($form['save_as']) ?>" placeholder="np. Podstawowe komendy"></div>
          <details class="lab-help"><summary>Co można wpisać w krokach</summary><dl><?php foreach ($model['help'] as $line => $text): ?><div><dt><code><?= $escape($line) ?></code></dt><dd><?= $escape($text) ?></dd></div><?php endforeach ?></dl></details>
        </details>

        <details class="lab-more"<?= $sheet !== null || $form['sheet'] !== '' ? ' open' : '' ?>>
          <summary>Arkusz od ekipy <small>plik Markdown z listą rzeczy do sprawdzenia</small></summary>
          <p class="gen-hint">Nie masz arkusza? <a href="<?= $escape($model['template']) ?>">Pobierz wzór dla <?= $escape($plugin) ?></a>.</p>
          <div class="gen-field"><div class="gen-label"><label for="lab-file">Plik z arkuszem (.md)</label></div><input id="lab-file" type="file" name="sheet_file" accept=".md,.markdown,.txt"></div>
          <?php if ($form['sheet'] !== ''): ?>
          <?php if ($sheet !== null): ?>
          <div class="gen-notice"><strong><?= $escape($sheet['title']) ?></strong><br>Automat sprawdzi punkty: <?= (int) $sheet['automatic'] ?>. Człowiek sprawdzi: <?= (int) $sheet['manual'] ?>. Gracz <?= $sheet['operator'] ? 'jest operatorem' : 'nie jest operatorem' ?>.</div>
          <details class="lab-help"><summary>Punkty arkusza (<?= count($sheet['items']) ?>)</summary><dl><?php foreach ($sheet['items'] as $item): ?><div><dt><?= $escape($item['title']) ?> <small><?= $escape($item['who']) ?></small></dt><dd><?= $escape($item['text']) ?></dd></div><?php endforeach ?></dl></details>
          <?php endif ?>
          <div class="gen-field"><div class="gen-label"><label for="lab-sheet">Treść arkusza</label></div><textarea id="lab-sheet" name="sheet" rows="14" spellcheck="false"><?= $escape($form['sheet']) ?></textarea></div>
          <?php endif ?>
          <div class="gen-field"><div class="gen-label"><label for="lab-sheet-save">Zapisz kroki arkusza jako scenariusz (opcjonalnie)</label></div><input id="lab-sheet-save" name="sheet_save_as" maxlength="80" value="<?= $escape($form['sheet_save_as']) ?>"></div>
          <button class="gen-secondary" type="submit" name="intent" value="check">Sprawdź arkusz bez uruchamiania</button>
        </details>
      </fieldset>

      <fieldset class="lab-card" id="lab-server">
        <legend>Na jakim serwerze?</legend>
        <div class="gen-field"><div class="gen-label"><label for="lab-engine">Silnik</label></div>
          <select id="lab-engine" name="engine" data-lab-refresh="lab-server"><?php foreach ($model['engines'] as $value => $label): ?><option value="<?= $escape($value) ?>"<?= $value === $form['engine'] ? ' selected' : '' ?>><?= $escape($label) ?></option><?php endforeach ?></select>
          <button class="gen-secondary" type="submit" name="intent" value="refresh" formaction="<?= $escape($model['action']) ?>#lab-server" data-lab-reload>Pokaż wersje tego silnika</button></div>
        <p class="gen-hint">Wersja gry. Zaznacz najwyżej <?= (int) $model['max_versions'] ?>.</p>
        <?php if (count($model['versions']) < ($form['engine'] === 'paper' ? 2 : 1)): ?><p class="gen-empty">Lista wersji tego silnika jest teraz niedostępna. Spróbuj za kilka minut.</p><?php endif ?>
        <div class="lab-versions">
          <?php foreach ($model['versions'] as $item): ?>
          <label><input type="checkbox" name="versions[]" value="<?= $escape($item['id']) ?>" data-lab-server="<?= $escape($item['title']) ?>"<?= $item['checked'] ? ' checked' : '' ?><?= $item['disabled'] ? ' disabled' : '' ?>><span><strong><?= $escape($item['id']) ?></strong><?php if ($item['detail'] !== ''): ?><small><?= $escape($item['detail']) ?></small><?php endif ?></span></label>
          <?php endforeach ?>
        </div>
        <?php $missing = array_filter($model['versions'], static fn (array $item): bool => $form['engine'] === 'spigot' && $item['disabled']); if ($missing !== []): ?>
        <div class="gen-field"><div class="gen-label"><label for="lab-spigot">Zbuduj brakującą wersję Spigota</label></div>
          <select id="lab-spigot" name="spigot"><?php foreach ($missing as $item): ?><option value="<?= $escape($item['id']) ?>"><?= $escape($item['id']) ?></option><?php endforeach ?></select>
          <button class="gen-secondary" type="submit" name="intent" value="spigot" formaction="<?= $escape($model['action']) ?>#lab-server">Zbuduj w Server Provisionerze</button>
          <span class="gen-hint">Spigota nie można pobrać gotowego. Budowa trwa kilka do kilkunastu minut, potem wersja będzie do wyboru. Budując, akceptujesz EULA Minecrafta.</span></div>
        <?php endif ?>
      </fieldset>

      <fieldset class="lab-card" id="lab-plugins">
        <legend>Pluginy na serwerze testowym</legend>
        <?php $others = $model['companions']; if ($others['error'] !== ''): ?><p class="gen-error"><?= $escape($others['error']) ?></p><?php else: ?>
        <?php if ($others['required'] === []): ?><p class="gen-hint">Ten plugin nie wymaga innych pluginów.</p><?php else: ?>
        <p class="gen-hint">Bez tych pluginów testowany plugin się nie włączy. SyntaxLab zainstaluje je sam.</p>
        <ul class="lab-manual"><?php foreach ($others['required'] as $item): $options = $item['options']; ?>
          <li><strong><?= $escape($item['name']) ?></strong>
            <?php if ($options === []): ?><span class="gen-error">Nie znaleziono go w Build Explorerze, Modrinth ani w Hangarze. Bez niego test nie ruszy.</span>
            <?php elseif (count($options) === 1): ?><span><?= $escape($options[0]['label']) ?></span>
            <?php else: ?><select name="choices[<?= $escape($item['name']) ?>]" aria-label="Który projekt to <?= $escape($item['name']) ?>?"><option value="">Kilka projektów ma tę nazwę. Wybierz właściwy.</option><?php foreach ($options as $option): ?><option value="<?= $escape($option['reference']) ?>"<?= $option['reference'] === $item['chosen'] ? ' selected' : '' ?>><?= $escape($option['label']) ?></option><?php endforeach ?></select><?php endif ?></li>
        <?php endforeach ?></ul><?php endif ?>
        <?php if ($others['optional'] !== []): ?>
        <h3>Plugin umie z nimi współpracować</h3>
        <div class="gen-options"><?php foreach ($others['optional'] as $item): ?>
          <label class="gen-option"><input type="checkbox" name="extras[]" value="<?= $escape($item['reference']) ?>" data-lab-plugin="<?= $escape($item['name']) ?>"<?= $item['checked'] ? ' checked' : '' ?>><span><strong><?= $escape($item['name']) ?></strong><small><?= $escape($item['label']) ?></small></span></label>
        <?php endforeach ?></div><?php endif ?>
        <?php if ($others['unknown'] !== []): ?><p class="gen-hint">Współpracuje też z: <?= $escape(implode(', ', $others['unknown'])) ?>. Dodasz je wyszukiwarką poniżej.</p><?php endif ?>
        <?php $more = [...($others['found'] ?? []), ...$others['catalogue']]; ?>
        <details class="lab-more"<?= $others['found'] !== null || array_filter($more, static fn (array $item): bool => $item['checked']) !== [] ? ' open' : '' ?>>
          <summary>Inne pluginy <small>dodaj dowolny plugin do sprawdzenia współpracy</small></summary>
          <div class="gen-field"><div class="gen-label"><label for="lab-find">Szukaj w Modrinth i Hangarze</label></div><input id="lab-find" name="find" maxlength="60" value="<?= $escape($form['find']) ?>" data-lab-find>
            <button class="gen-secondary" type="submit" name="intent" value="refresh" formaction="<?= $escape($model['action']) ?>#lab-plugins">Szukaj</button></div>
          <?php if ($others['found'] === []): ?><p class="gen-empty">Nic nie znaleziono dla tego silnika.</p><?php endif ?>
          <div class="gen-options"><?php foreach ($more as $item): ?>
            <label class="gen-option"><input type="checkbox" name="extras[]" value="<?= $escape($item['reference']) ?>" data-lab-plugin="<?= $escape($item['label']) ?>"<?= $item['checked'] ? ' checked' : '' ?>><span><strong><?= $escape($item['label']) ?></strong></span></label>
          <?php endforeach ?></div>
        </details>
        <p class="gen-hint">Każdy plik przechodzi skan bezpieczeństwa. Jeśli skan zatrzyma plugin, test nie ruszy, a powód będzie w raporcie.</p>
        <?php endif ?>
      </fieldset>

      <fieldset class="lab-card">
        <legend>Opcje</legend>
        <div class="gen-field"><div class="gen-label"><label for="lab-build">Build</label></div>
          <select id="lab-build" name="build" data-lab-refresh="lab-plugins"><?php foreach ($model['builds'] as $value => $label): ?><option value="<?= $escape($value) ?>"<?= (string) $value === $form['build'] ? ' selected' : '' ?>><?= $escape($label) ?></option><?php endforeach ?></select>
          <span class="gen-hint">Domyślnie najnowszy build z Build Explorera.</span></div>
        <div class="gen-options"><label class="gen-option"><input type="checkbox" name="automatic" value="1"<?= $form['automatic'] ? ' checked' : '' ?>><span><strong>Powtarzaj po każdym nowym buildzie</strong><small>Dotyczy zaznaczonych i zapisywanych scenariuszy na jednej wersji. W Server Provisionerze powstanie zwykły serwer, który zostaje: uruchomisz go w Konsoli Minecraft, a każdy przetestowany build wgra się na niego sam. Zaznaczając, akceptujesz EULA Minecrafta. Automat wyłączysz w zakładce Scenariusze.</small></span></label></div>
      </fieldset>
    </div>

    <aside class="gen-preview lab-summary">
      <h2>Podsumowanie</h2>
      <dl class="gen-values"><div><dt>Plugin</dt><dd><?= $escape($plugin) ?></dd></div><div><dt>Build</dt><dd data-lab-build><?= $escape($model['builds'][$form['build']] ?? reset($model['builds'])) ?></dd></div></dl>
      <ul data-lab-chosen aria-live="polite"></ul>
      <p class="gen-hint" data-lab-place></p>
      <p class="gen-hint" data-lab-time>Jeden test trwa zwykle około dwóch minut. Testy wykonują się po kolei.</p>
      <button class="gen-primary" type="submit" name="intent" value="start"<?= $model['ready'] ? '' : ' disabled' ?>>Uruchom test</button>
      <?php if (!$model['ready']): ?><p class="gen-error">Najpierw przypisz środowisko syntaxlab-paper-fixture w zakładce Środowiska.</p><?php endif ?>
    </aside>
  </form>
  <?php endif ?>
</div>
