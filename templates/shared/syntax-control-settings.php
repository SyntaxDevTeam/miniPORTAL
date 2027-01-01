<?php
declare(strict_types=1);

$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$action = $this->url('settings',['page'=>$page]+$filters);
?>
<?php if ($rows === []): ?>
    <?php $theme->render_text($this->t('Brak repozytoriów w tym widoku.','No repositories in this view.')); ?>
<?php else: ?>
    <?php if ($manage): ?>
    <form class="admin-bulk-action" id="ci-repository-bulk" action="<?= $escape($action) ?>" method="post">
        <input type="hidden" name="_token" value="<?= $escape($token) ?>">
        <label for="ci-bulk-operation"><?= $escape($this->t('Dla zaznaczonych','For selected')) ?></label>
        <select id="ci-bulk-operation" class="form-select form-select-sm w-auto" name="operation">
            <option value="enable"><?= $escape($this->t('Włącz monitoring','Enable monitoring')) ?></option>
            <option value="disable"><?= $escape($this->t('Wyłącz monitoring','Disable monitoring')) ?></option>
        </select>
        <button class="btn btn-sm btn-secondary" type="submit" data-admin-bulk-submit disabled><?= $escape($this->t('Zastosuj','Apply')) ?></button>
        <span data-admin-bulk-count aria-live="polite"></span>
        <span data-ci-feedback role="status" class="visually-hidden"></span>
    </form>
    <?php endif; ?>
    <div class="table-responsive" data-ci-repositories
         data-save-error="<?= $escape($this->t('Nie udało się potwierdzić zapisu.','Could not confirm the save.')) ?>"
         data-saved="<?= $escape($this->t('Zapisano.','Saved.')) ?>">
        <table class="table table-hover admin-table align-middle mb-0">
            <thead><tr>
                <?php if ($manage): ?>
                <th scope="col" class="admin-bulk-select"><input class="form-check-input" type="checkbox" data-admin-bulk-all aria-label="<?= $escape($this->t('Zaznacz wszystkie na stronie','Select all on this page')) ?>"></th>
                <?php endif; ?>
                <th scope="col"><?= $escape($this->t('Repozytorium','Repository')) ?></th>
                <th scope="col" class="d-none d-md-table-cell"><?= $escape($this->t('Gałąź','Branch')) ?></th>
                <th scope="col" class="d-none d-md-table-cell"><?= $escape($this->t('Stan CI','CI status')) ?></th>
                <th scope="col">Monitoring</th>
            </tr></thead>
            <tbody>
            <?php foreach ($rows as $row): ?>
                <tr data-ci-repo="<?= (int)$row['id'] ?>">
                    <?php if ($manage): ?>
                    <td class="admin-bulk-select"><input class="form-check-input" type="checkbox" name="ids[]" form="ci-repository-bulk" value="<?= (int)$row['id'] ?>" data-admin-bulk-item aria-label="<?= $escape($row['repository']) ?>"></td>
                    <?php endif; ?>
                    <th scope="row" class="text-break">
                        <?= $escape($row['repository']) ?>
                        <small class="d-block d-md-none text-secondary fw-normal"><?= $escape($row['branch']) ?> · <span data-ci-status><?= $escape($this->status($row)) ?></span></small>
                    </th>
                    <td class="d-none d-md-table-cell"><?= $escape($row['branch']) ?></td>
                    <td class="d-none d-md-table-cell" data-ci-status><?= $escape($this->status($row)) ?></td>
                    <td>
                    <?php if ($manage && ($row['tracked'] || ($row['available'] && !$row['archived']))): ?>
                        <form data-ci-toggle class="admin-switch-action <?= $row['tracked'] ? 'is-on' : 'is-off' ?>" action="<?= $escape($action) ?>" method="post">
                            <input type="hidden" name="_token" value="<?= $escape($token) ?>">
                            <input type="hidden" name="operation" value="toggle">
                            <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                            <input type="hidden" name="quick_toggle_value" value="<?= $row['tracked'] ? '0' : '1' ?>">
                            <button class="admin-switch-button" type="submit" role="switch" aria-checked="<?= $row['tracked'] ? 'true' : 'false' ?>"
                                    aria-label="<?= $escape($this->t('Monitoruj ','Monitor ').$row['repository']) ?>">
                                <span class="admin-switch-track" aria-hidden="true"><span class="admin-switch-knob"></span></span>
                                <span class="admin-switch-state" aria-hidden="true"><?= $row['tracked'] ? 'ON' : 'OFF' ?></span>
                            </button>
                            <small data-ci-feedback role="status" class="visually-hidden"></small>
                        </form>
                    <?php else: ?>
                        <?= $escape($row['tracked'] ? $this->t('Włączony','Enabled') : $this->t('Wyłączony','Disabled')) ?>
                    <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?php if ($manage && $rows !== []): ?>
<script src="/templates/shared/assets/js/syntax-control-settings.js?v=1" defer></script>
<?php endif; ?>
