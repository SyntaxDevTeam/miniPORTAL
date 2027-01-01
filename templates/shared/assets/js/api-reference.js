(async () => {
    'use strict';
    const root = document.querySelector('[data-api-reference]');
    if (!root) return;
    const glossary = root.querySelector('.api-reference__glossary');
    if (glossary && window.matchMedia('(max-width: 760px)').matches) glossary.open = false;
    const loading = root.querySelector('[data-api-loading]');
    const error = root.querySelector('[data-api-error]');
    const showError = () => { loading.hidden = true; error.hidden = false; };
    try {
        if (typeof window.SwaggerUIBundle !== 'function') throw new Error('Swagger UI unavailable');
        const specUrl = new URL(root.dataset.specUrl, window.location.origin);
        if (specUrl.origin !== window.location.origin) throw new Error('External specification rejected');
        const response = await fetch(specUrl.href, {credentials: 'same-origin', headers: {Accept: 'application/json'}});
        if (!response.ok) throw new Error('Specification unavailable');
        const spec = await response.json();
        if (!spec.openapi || !spec.paths) throw new Error('Invalid specification');
        const ui = window.SwaggerUIBundle({
            spec,
            dom_id: '#api-reference-swagger',
            layout: 'BaseLayout',
            deepLinking: true,
            filter: true,
            docExpansion: 'list',
            defaultModelsExpandDepth: -1,
            defaultModelExpandDepth: 2,
            displayRequestDuration: true,
            displayOperationId: false,
            showExtensions: false,
            showCommonExtensions: false,
            tryItOutEnabled: false,
            supportedSubmitMethods: ['get', 'head'],
            validatorUrl: null,
            queryConfigEnabled: false,
            persistAuthorization: false,
            syntaxHighlight: false,
            requestInterceptor: request => {
                const target = new URL(request.url, window.location.origin);
                if (target.origin !== window.location.origin || !target.pathname.startsWith('/api/v2/builds')) {
                    throw new Error('Konsola wykonuje zapytania wyłącznie do API tej witryny.');
                }
                request.credentials = 'same-origin';
                return request;
            },
            onComplete: () => {
                loading.hidden = true;
                window.requestAnimationFrame(() => {
                    const filter = root.querySelector('.filter-container input, input[placeholder="Filter by tag or path"]');
                    if (filter) {
                        filter.placeholder = 'Szukaj endpointu lub grupy…';
                        filter.setAttribute('aria-label', 'Szukaj endpointu lub grupy');
                    }
                });
                root.dataset.apiReady = 'true';
            },
            onFailure: showError,
        });
        // Swagger only follows a deep link once, during its first render. These links must work every time.
        const tags = new Map((spec.tags || []).map(tag => [tag.name, true]));
        const frame = () => new Promise(resolve => window.requestAnimationFrame(() => window.requestAnimationFrame(resolve)));
        const open = async hash => {
            let parts;
            try {
                parts = decodeURIComponent(hash).replace(/^#\//, '').split('/');
            } catch {
                return;
            }
            const [tag, operation] = parts;
            if (!tag || (tags.size > 0 && !tags.has(tag))) return;
            // A search can hide the target, so it is cleared first.
            if (ui.layoutSelectors.currentFilter() !== true) ui.layoutActions.updateFilter('');
            ui.layoutActions.show(['operations-tag', tag], true);
            if (operation) ui.layoutActions.show(['operations', tag, operation], true);
            await frame();
            const swagger = root.querySelector('#api-reference-swagger');
            const target = operation
                ? [...swagger.querySelectorAll('.opblock')].find(node => node.id.endsWith('-' + operation))
                : [...swagger.querySelectorAll('.opblock-tag')].find(node => node.dataset.tag === tag)?.closest('.opblock-tag-section');
            if (!target) return;
            const calm = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            target.scrollIntoView({block: 'start', behavior: calm ? 'auto' : 'smooth'});
            target.querySelector('.opblock-tag, .opblock-summary-control')?.focus({preventScroll: true});
            root.querySelectorAll('.api-reference__resources a').forEach(link => {
                const active = decodeURIComponent(link.hash) === '#/' + tag;
                if (active) link.setAttribute('aria-current', 'true'); else link.removeAttribute('aria-current');
            });
        };
        root.addEventListener('click', event => {
            const link = event.target.closest('a[href^="#/"]');
            if (!link || link.closest('.swagger-ui') || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            window.history.pushState(null, '', link.hash);
            open(link.hash);
        });
        window.addEventListener('popstate', () => {
            if (window.location.hash.startsWith('#/')) open(window.location.hash);
        });
    } catch {
        showError();
    }
})();
