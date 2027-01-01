<?php

declare(strict_types=1);

$communityId = 'system.community';
$total = count($widgets);
$visible = count(array_filter($widgets, static fn (array $widget): bool => $widget['enabled']));
?>
<div id="admin-dashboard-widgets" class="admin-public-nav admin-dashboard-widgets" data-dashboard-widgets>
    <p class="admin-public-nav__hint">Ustaw domyślną widoczność widżetów w tej instalacji. Osobisty układ można zmienić w opcji „Dostosuj Dashboard”.</p>
    <form class="admin-public-nav__form" action="index.php?route=/admin/settings" method="post"
          data-widget-update-url="index.php?route=/admin/settings/dashboard/update">
        <?php $this->csrf_field($csrfToken); ?>
        <input type="hidden" name="settings_scope" value="dashboard">
        <input type="hidden" name="dashboard_editor" value="compact">
        <input type="hidden" name="dashboard_community" value="0">
        <label class="admin-public-nav__summary dashboard-widgets__community">
            <span>
                <strong>Dashboard społeczności</strong>
                <small>Pomija systemowe metryki i panele.</small>
            </span>
            <span class="form-check form-switch">
                <input class="form-check-input" type="checkbox" role="switch" name="dashboard_community"
                       value="1" data-widget-switch="<?= $communityId ?>"<?= $community ? ' checked' : '' ?>>
            </span>
        </label>
        <div class="admin-public-nav__toolbar dashboard-widgets__toolbar" data-widget-filters hidden>
            <label>Szukaj widżetu
                <input class="form-control form-control-sm" type="search" placeholder="Nazwa lub opis…" autocomplete="off" data-widget-search>
            </label>
            <label>Rodzaj
                <select class="form-select form-select-sm" data-widget-type>
                    <option value="">Wszystkie</option>
                    <option value="metric">Metryki</option>
                    <option value="panel">Panele</option>
                </select>
            </label>
            <label>Domyślna widoczność
                <select class="form-select form-select-sm" data-widget-visibility>
                    <option value="">Wszystkie</option>
                    <option value="visible">Widoczne</option>
                    <option value="hidden">Ukryte</option>
                </select>
            </label>
            <span class="admin-public-nav__count" data-widget-count aria-live="polite"><?= $total ?> z <?= $total ?> · widoczne <?= $visible ?></span>
        </div>
        <div class="admin-public-nav__scroll" tabindex="0" role="region" aria-label="Widżety Dashboardu">
            <table class="admin-public-nav__table">
                <thead><tr><th scope="col">Widżet / rodzaj</th><th scope="col">Domyślnie widoczny</th></tr></thead>
                <tbody>
                <?php foreach ($widgets as $widget): ?>
                    <?php $id = $escape($widget['id']); ?>
                    <tr data-widget-row data-widget-type="<?= $escape($widget['type']) ?>">
                        <th scope="row">
                            <span class="admin-public-nav__name"><?= $escape($widget['label']) ?></span>
                            <small class="admin-public-nav__href"><?= $widget['type'] === 'metric' ? 'Metryka' : 'Panel' ?><?= $widget['description'] !== '' ? ' · ' . $escape($widget['description']) : '' ?></small>
                        </th>
                        <td>
                            <input type="hidden" name="widgets[<?= $id ?>]" value="0">
                            <label class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" role="switch" name="widgets[<?= $id ?>]"
                                       value="1" data-widget-switch="<?= $id ?>"<?= $widget['enabled'] ? ' checked' : '' ?>>
                                <span class="visually-hidden">Domyślnie widoczny — <?= $escape($widget['label']) ?></span>
                            </label>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p class="admin-public-nav__empty" data-widget-empty hidden>Brak widżetów spełniających wybrane kryteria.</p>
        <div class="admin-public-nav__actions">
            <span data-widget-status role="status"></span>
            <button class="btn btn-primary" type="submit" data-widget-submit>Zapisz widżety</button>
        </div>
    </form>
</div>
