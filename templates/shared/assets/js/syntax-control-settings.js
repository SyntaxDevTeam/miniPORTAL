(() => {
    const table = document.querySelector('[data-ci-repositories]');
    if (!table) return;

    const bulk = document.getElementById('ci-repository-bulk');
    const rows = new Map(Array.from(table.querySelectorAll('[data-ci-repo]'),
        row => [row.dataset.ciRepo, row]));
    let saving = false;

    async function save(event) {
        event.preventDefault();
        if (saving) return;

        const form = event.currentTarget;
        const feedback = form.querySelector('[data-ci-feedback]');
        const fields = new FormData(form);
        saving = true;
        feedback.textContent = '';
        feedback.classList.add('visually-hidden');
        form.setAttribute('aria-busy', 'true');
        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: { Accept: 'application/json' },
                body: fields,
            });
            if (!response.ok) throw new Error('Save failed');
            const { repositories } = await response.json();
            for (const { id, tracked, status } of repositories) {
                const row = rows.get(id);
                if (!row) continue;
                row.querySelectorAll('[data-ci-status]').forEach(label => { label.textContent = status; });
                const toggle = row.querySelector('[data-ci-toggle]');
                if (!toggle) continue;
                toggle.classList.toggle('is-on', tracked);
                toggle.classList.toggle('is-off', !tracked);
                toggle.elements.quick_toggle_value.value = tracked ? '0' : '1';
                toggle.querySelector('[role="switch"]').setAttribute('aria-checked', String(tracked));
                toggle.querySelector('.admin-switch-state').textContent = tracked ? 'ON' : 'OFF';
            }
            if (form !== bulk && !repositories.some(row => row.id === fields.get('id')
                && row.tracked === (fields.get('quick_toggle_value') === '1'))) {
                throw new Error('State not saved');
            }
            feedback.textContent = table.dataset.saved;
        } catch {
            feedback.classList.remove('visually-hidden');
            feedback.textContent = table.dataset.saveError;
        } finally {
            form.removeAttribute('aria-busy');
            saving = false;
        }
    }

    table.querySelectorAll('[data-ci-toggle]').forEach(form => form.addEventListener('submit', save));
    bulk?.addEventListener('submit', save);
})();
