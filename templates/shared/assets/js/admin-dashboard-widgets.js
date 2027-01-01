'use strict';

(() => {
    const editor = document.querySelector('[data-dashboard-widgets]');
    if (!editor) return;

    const form = editor.querySelector('form');
    const search = form.querySelector('[data-widget-search]');
    const type = form.querySelector('select[data-widget-type]');
    const visibility = form.querySelector('[data-widget-visibility]');
    const count = form.querySelector('[data-widget-count]');
    const empty = form.querySelector('[data-widget-empty]');
    const status = form.querySelector('[data-widget-status]');
    const rows = Array.from(form.querySelectorAll('[data-widget-row]'));
    const fold = (value) => value.toLocaleLowerCase('pl').normalize('NFD').replace(/\p{M}/gu, '').replace(/ł/g, 'l');
    const rowSwitch = (row) => row.querySelector('[data-widget-switch]');
    let pending = 0;
    let failed = false;

    const refresh = () => {
        const terms = fold(search.value).trim().split(/\s+/).filter(Boolean);
        let matches = 0;
        let visible = 0;
        for (const row of rows) {
            const enabled = rowSwitch(row).checked;
            const matchesSearch = terms.every((term) => fold(row.querySelector('th').textContent).includes(term));
            row.hidden = !(matchesSearch && (!type.value || row.dataset.widgetType === type.value)
                && (!visibility.value || enabled === (visibility.value === 'visible')));
            if (!row.hidden) matches++;
            if (enabled) visible++;
        }
        count.textContent = `${matches} z ${rows.length} · widoczne ${visible}`;
        empty.hidden = matches !== 0;
    };

    form.querySelector('[data-widget-filters]').hidden = false;
    form.querySelector('[data-widget-submit]').hidden = true;
    status.textContent = 'Zmiany zapisują się automatycznie.';
    search.addEventListener('input', refresh);
    type.addEventListener('change', refresh);
    visibility.addEventListener('change', refresh);
    form.addEventListener('submit', (event) => event.preventDefault());

    for (const control of form.querySelectorAll('[data-widget-switch]')) {
        control.addEventListener('change', async () => {
            const value = control.checked;
            if (control.hasAttribute('aria-busy')) {
                control.checked = !value;
                return;
            }
            const id = control.dataset.widgetSwitch;
            if (pending === 0) failed = false;
            pending++;
            control.setAttribute('aria-busy', 'true');
            if (!failed) {
                status.textContent = 'Zapisywanie…';
                status.classList.remove('is-error');
            }
            try {
                const response = await fetch(form.dataset.widgetUpdateUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {'Accept': 'application/json'},
                    body: new URLSearchParams({
                        _token: form.querySelector('[name="_token"]').value,
                        widget_id: id,
                        enabled: value ? '1' : '0',
                    }),
                });
                const result = await response.json().catch(() => null);
                if (!response.ok || result?.ok !== true || result.id !== id || result.enabled !== value) {
                    throw new Error(result?.message || 'Nie udało się zapisać widżetu.');
                }
            } catch (error) {
                failed = true;
                control.checked = !value;
                status.textContent = error instanceof Error ? error.message : 'Nie udało się zapisać widżetu.';
                status.classList.add('is-error');
            } finally {
                control.removeAttribute('aria-busy');
                pending--;
                if (pending === 0 && !failed) status.textContent = 'Zapisano.';
                refresh();
                if (document.activeElement === control && control.closest('[data-widget-row]')?.hidden) search.focus();
            }
        });
    }
})();
