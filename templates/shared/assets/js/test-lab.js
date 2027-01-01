// Test lab (TestLabThemeInterface): refreshes the live view and keeps the wizard summary current.
(() => {
    const wizard = document.querySelector('[data-lab-wizard]');
    if (wizard) {
        const chosen = wizard.querySelector('[data-lab-chosen]');
        const build = wizard.querySelector('[data-lab-build]');
        const time = wizard.querySelector('[data-lab-time]');
        const place = wizard.querySelector('[data-lab-place]');
        const value = (name) => (wizard.elements[name]?.value || '').trim();
        const update = () => {
            const names = [...wizard.querySelectorAll('[data-lab-title]:checked')].map((input) => input.dataset.labTitle);
            if (value('steps')) names.push('Własne kroki');
            if (value('sheet') || wizard.elements.sheet_file?.files.length) names.push('Arkusz od ekipy');
            chosen.replaceChildren(...(names.length ? names : ['Nic jeszcze nie wybrano']).map((name) => {
                const item = document.createElement('li');
                item.textContent = name;
                return item;
            }));
            const servers = [...wizard.querySelectorAll('[data-lab-server]:checked')].map((input) => input.dataset.labServer);
            const others = [...wizard.querySelectorAll('[data-lab-plugin]:checked')].map((input) => input.dataset.labPlugin);
            place.textContent = (servers.length ? 'Serwer: ' + servers.join(', ') : 'Zaznacz wersję serwera') + (others.length ? '. Dodatkowe pluginy: ' + others.join(', ') : '') + '.';
            const select = wizard.elements.build;
            build.textContent = select.options[select.selectedIndex]?.textContent || '';
            const count = names.length * servers.length;
            time.textContent = count > 1
                ? 'Testów: najwyżej ' + count + '. Wykonają się po kolei, zwykle razem około ' + count * 2 + ' minut.'
                : 'Jeden test trwa zwykle około dwóch minut.';
        };
        wizard.addEventListener('input', update);
        wizard.addEventListener('change', update);
        // Versions and required plugins depend on the engine and the build, so the server renders them again.
        const reload = wizard.querySelector('[data-lab-reload]');
        reload.style.display = 'none';
        wizard.querySelectorAll('[data-lab-refresh]').forEach((select) => select.addEventListener('change', () => {
            reload.formAction = reload.getAttribute('formaction').replace(/#.*$/, '#' + select.dataset.labRefresh);
            reload.click();
        }));
        wizard.querySelector('[data-lab-find]')?.addEventListener('keydown', (event) => {
            if (event.key !== 'Enter') return;
            event.preventDefault();
            event.target.parentElement.querySelector('button').click();
        });
        update();
    }

    let lab = document.querySelector('[data-lab]');
    if (!lab) return;
    let timer = 0;
    let running = false;
    let failures = 0;
    let shown = Date.now();

    const consoleBox = () => lab.querySelector('[data-lab-console]');
    const toEnd = (box) => { if (box) box.scrollTop = box.scrollHeight; };
    // A replaced gear or stage mark continues its turn instead of starting over.
    const turn = () => lab.querySelectorAll('.lab-gear, .is-current .gen-stage-mark').forEach((node) => { node.style.animationDelay = -(Date.now() % 4000) + 'ms'; });
    const note = (text) => { lab.querySelector('[data-lab-note]').textContent = text; };
    const schedule = () => {
        clearTimeout(timer);
        if (lab.dataset.labPoll && !document.hidden) {
            timer = setTimeout(check, Math.min(30000, Number(lab.dataset.labDelay) * 1000 * 2 ** failures));
        }
    };

    async function check() {
        if (running || document.hidden || !lab.dataset.labPoll) return;
        running = true;
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 10000);
        try {
            const response = await fetch(lab.dataset.labPoll, {
                headers: { Accept: 'text/html', 'X-Lab-Fragment': '1' }, cache: 'no-store', credentials: 'same-origin', signal: controller.signal,
            });
            if (response.status === 401 || response.status === 403) {
                delete lab.dataset.labPoll;
                note('Sesja wygasła. Zaloguj się ponownie i odśwież stronę.');
                return;
            }
            if (!response.ok) throw new Error('HTTP ' + response.status);
            const template = document.createElement('template');
            template.innerHTML = await response.text();
            const next = template.content.querySelector('[data-lab]');
            if (!next) throw new Error('Missing fragment');
            failures = 0;
            // A click or a selection in progress would be lost with the old element.
            const selection = getSelection();
            if (next.innerHTML !== lab.innerHTML && !(selection && !selection.isCollapsed && lab.contains(selection.anchorNode))) {
                const box = consoleBox();
                const position = box && box.scrollHeight - box.scrollTop - box.clientHeight > 30 ? box.scrollTop : null;
                const focused = lab.contains(document.activeElement) ? document.activeElement.getAttribute('aria-label') : null;
                const opened = [...lab.querySelectorAll('.lab-known[open] > summary time')].map((node) => node.textContent);
                next.querySelectorAll('.lab-known').forEach((node) => { node.open = opened.includes(node.querySelector('time')?.textContent); });
                lab.replaceWith(next);
                lab = next;
                turn();
                shown = Date.now();
                if (position === null) toEnd(consoleBox());
                else if (consoleBox()) consoleBox().scrollTop = position;
                if (focused) [...lab.querySelectorAll('[aria-label]')].find((node) => node.getAttribute('aria-label') === focused)?.focus({ preventScroll: true });
            }
        } catch {
            if (!document.hidden) {
                failures = Math.min(4, failures + 1);
                note('Brak połączenia z panelem. Próbuję ponownie.');
            }
        } finally {
            clearTimeout(timeout);
            running = false;
            schedule();
        }
    }

    setInterval(() => {
        const clock = lab.querySelector('[data-lab-elapsed]');
        if (!clock) return;
        const seconds = Number(clock.dataset.labElapsed) + Math.floor((Date.now() - shown) / 1000);
        clock.textContent = Math.floor(seconds / 60) + ':' + String(seconds % 60).padStart(2, '0');
    }, 1000);
    document.addEventListener('visibilitychange', () => {
        clearTimeout(timer);
        if (!document.hidden) check();
    });
    turn();
    toEnd(consoleBox());
    schedule();
})();
