// Refreshes a staged job view (GeneratorThemeInterface::render_job_progress). The server
// returns the same element as a fragment; while the job runs it keeps data-job-poll.
// Adaptive backoff: the delay grows while nothing changes and resets on progress.
(() => {
    let job = document.querySelector('[data-job][data-job-poll]');
    if (!job) return;
    const minimum = Math.max(1, Number(job.dataset.jobDelay) || 2) * 1000;
    const maximum = 15000;
    let delay = minimum;
    let timer = 0;
    let running = false;
    let controller = null;
    let signature = job.textContent;

    const note = (text) => {
        const node = job.querySelector('[data-job-note]');
        if (node) node.textContent = text;
    };
    const schedule = () => {
        clearTimeout(timer);
        if (job.dataset.jobPoll && !document.hidden) timer = setTimeout(check, delay);
    };

    async function check() {
        if (running || document.hidden || !job.dataset.jobPoll) return;
        running = true;
        controller?.abort();
        controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 10000);
        try {
            const response = await fetch(job.dataset.jobPoll, {
                headers: { Accept: 'text/html', 'X-Job-Fragment': '1' },
                cache: 'no-store',
                credentials: 'same-origin',
                signal: controller.signal,
            });
            if ([401, 403, 404].includes(response.status)) {
                delete job.dataset.jobPoll;
                note(response.status === 404 ? 'Zadanie nie jest już dostępne.' : 'Sesja wygasła. Odśwież stronę po zalogowaniu.');
                return;
            }
            if (!response.ok) throw new Error('HTTP ' + response.status);
            const template = document.createElement('template');
            template.innerHTML = (await response.text()).trim();
            const next = template.content.querySelector('[data-job]');
            if (!next) throw new Error('Missing fragment');
            const events = job.querySelector('.gen-events');
            if (events?.open) next.querySelector('.gen-events')?.setAttribute('open', '');
            const changed = next.textContent !== signature;
            job.replaceWith(next);
            job = next;
            signature = next.textContent;
            delay = changed ? minimum : Math.min(maximum, Math.round(delay * 1.5));
        } catch {
            if (document.hidden) return;
            delay = Math.min(30000, delay * 2);
            note('Brak połączenia. Kolejna próba za ' + Math.round(delay / 1000) + ' s.');
        } finally {
            clearTimeout(timeout);
            running = false;
            schedule();
        }
    }

    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            clearTimeout(timer);
            controller?.abort();
        } else {
            delay = minimum;
            check();
        }
    });
    schedule();
})();
