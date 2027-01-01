<?php

declare(strict_types=1);

$target = $isMenu ? '/admin/navigation' : '/admin/dashboard/customize';
?>
<form class="admin-layout-editor" method="post" action="index.php?route=<?= $target ?>"<?= $isMenu ? ' data-menu-layout' : '' ?>>
    <?php $this->csrf_field($csrfToken); ?>
    <div class="admin-layout-editor-toolbar">
        <div>
            <button class="btn btn-primary" type="submit">Zapisz układ</button>
            <a class="btn btn-outline-light" href="index.php?route=<?= $isMenu ? '/admin/settings' : '/admin' ?>">Wróć</a>
        </div>
        <button class="btn btn-outline-secondary" name="reset" value="1" type="submit" formnovalidate>Przywróć ustawienia domyślne</button>
    </div>
    <?php if ($isMenu): ?>
        <datalist id="admin-workspace-categories">
            <?php foreach ($model['categories'] as $category): ?>
                <option value="<?= $escape($category) ?>"></option>
            <?php endforeach; ?>
        </datalist>
        <?php
        $groups = [];
        foreach ($model['rows'] as $item) {
            $section = $item['effective_section'] ?? $item['custom']['section'] ?? '';
            $groups[$section !== '' ? $section : $item['section']][] = $item;
        }
        ?>
        <p class="text-secondary mb-0">Rozwiń kategorię, aby ustawić kolejność jej pozycji. W polu „Kategoria” możesz wybrać istniejącą nazwę lub wpisać nową. Puste pole przywraca kategorię domyślną.</p>
        <noscript><p>Niższa liczba daje wyższą pozycję w kategorii. Pusta kolejność przywraca wartość domyślną.</p></noscript>
        <div class="admin-menu-layout-groups" data-menu-layout-groups>
            <?php foreach ($groups as $category => $items): ?>
                <details class="admin-layout-section" data-menu-layout-group="<?= $escape((string) $category) ?>">
                    <summary><span><?= $escape((string) $category) ?></span> <small data-menu-layout-count><?= count($items) ?></small></summary>
                    <div data-menu-layout-rows>
                        <?php foreach ($items as $item): ?>
                            <?php $name = 'rows[' . $escape($item['key']) . ']'; ?>
                            <div class="admin-layout-row">
                                <div><strong><?= $escape($item['label']) ?></strong><small><?= $escape($item['path']) ?></small></div>
                                <label>Kategoria<span class="visually-hidden"> — <?= $escape($item['label']) ?></span>
                                    <input class="form-control" type="text" name="<?= $name ?>[section]" list="admin-workspace-categories" maxlength="64"
                                        placeholder="<?= $escape($item['section']) ?>" value="<?= $escape($item['custom']['section'] ?? '') ?>" data-menu-layout-category>
                                </label>
                                <label data-menu-layout-order>Kolejność<span class="visually-hidden"> — <?= $escape($item['label']) ?></span>
                                    <input class="form-control" type="number" name="<?= $name ?>[order]" min="0" max="65535"
                                        placeholder="<?= $item['order'] ?>" value="<?= $item['custom']['order'] ?? '' ?>">
                                </label>
                                <label hidden>Miejsce<span class="visually-hidden"> — <?= $escape($item['label']) ?></span>
                                    <select class="form-select" data-menu-layout-position></select>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </details>
            <?php endforeach; ?>
        </div>
        <template data-menu-layout-template>
            <details class="admin-layout-section" data-menu-layout-group>
                <summary><span></span> <small data-menu-layout-count></small></summary>
                <div data-menu-layout-rows></div>
            </details>
        </template>
        <span class="visually-hidden" role="status" data-menu-layout-status></span>
    <?php else: ?>
        <?php if ($model['shortcuts'] !== []): ?>
            <details class="admin-layout-section" open>
                <summary>Moje skróty</summary>
                <p>Zaznaczone pozycje będą widoczne u góry Dashboardu.</p>
                <div class="admin-layout-shortcuts">
                    <?php foreach ($model['shortcuts'] as $shortcut): ?>
                        <label>
                            <input class="form-check-input" type="checkbox" name="shortcuts[]" value="<?= $escape($shortcut['path']) ?>"<?= $shortcut['selected'] ? ' checked' : '' ?>>
                            <span><?= $escape($shortcut['label']) ?><small><?= $escape($shortcut['section']) ?></small></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </details>
        <?php endif; ?>
        <?php foreach (['metric' => 'Metryki', 'panel' => 'Panele'] as $type => $label): ?>
            <details class="admin-layout-section" open>
                <summary><?= $label ?></summary>
                <p>Niższa liczba daje wyższą pozycję. Pusta kolejność zachowuje ustawienie modułu.</p>
                <?php foreach ($model['rows'] as $item): ?>
                    <?php if ($item['type'] !== $type) { continue; } ?>
                    <?php $name = 'rows[' . $escape($item['key']) . ']'; ?>
                    <div class="admin-layout-row">
                        <div><strong><?= $escape($item['label']) ?></strong><small><?= $escape($item['description']) ?></small></div>
                        <label>Widoczność<span class="visually-hidden"> — <?= $escape($item['label']) ?></span>
                            <select class="form-select" name="<?= $name ?>[visibility]">
                                <option value=""<?= $item['visible'] === null ? ' selected' : '' ?>>Domyślna (<?= $item['default_visible'] ? 'widoczny' : 'ukryty' ?>)</option>
                                <option value="show"<?= $item['visible'] === true ? ' selected' : '' ?>>Pokaż</option>
                                <option value="hide"<?= $item['visible'] === false ? ' selected' : '' ?>>Ukryj</option>
                            </select>
                        </label>
                        <label>Kolejność<span class="visually-hidden"> — <?= $escape($item['label']) ?></span>
                            <input class="form-control" type="number" name="<?= $name ?>[order]" min="0" max="65535"
                                placeholder="<?= $item['order'] ?>" value="<?= $item['custom_order'] ?? '' ?>">
                        </label>
                    </div>
                <?php endforeach; ?>
            </details>
        <?php endforeach; ?>
    <?php endif; ?>
</form>
