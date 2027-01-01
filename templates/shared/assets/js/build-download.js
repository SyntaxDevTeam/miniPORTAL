(() => {
    const dialog = document.getElementById('build-download-dialog');
    if (!(dialog instanceof HTMLDialogElement)) return;

    const platform = document.getElementById('build-download-platform');
    const game = document.getElementById('build-download-game');
    const channel = document.getElementById('build-download-channel');
    const gameWrap = dialog.querySelector('[data-build-download-game-wrap]');
    const status = dialog.querySelector('[data-build-download-status]');
    const platformLabelElement = dialog.querySelector('[data-build-download-platform-label]');
    const channelWrap = dialog.querySelector('[data-build-download-channel-wrap]');
    const actions = dialog.querySelector('[data-build-download-actions]');
    const files = dialog.querySelector('[data-build-download-files]');
    const versionOrder = new Intl.Collator('en', {numeric: true});
    const hint = dialog.querySelector('[data-build-download-hint]');
    const filename = dialog.querySelector('[data-build-download-filename]');
    const download = dialog.querySelector('[data-build-download]');
    const closeButtons = dialog.querySelectorAll('[data-build-download-close]');
    let opener;
    let scopedFiles = null;
    let project = '';
    let gameRequired = false;
    let resolveSequence = 0;

    const resetResult = () => {
        resolveSequence += 1;
        files.replaceChildren();
        filename.hidden = true;
        filename.textContent = '';
        status.textContent = '';
        download.href = '#';
        download.setAttribute('aria-disabled', 'true');
        download.setAttribute('tabindex', '-1');
    };

    const setOptions = (select, values, labels = {}) => {
        select.replaceChildren(new Option('Choose', ''));
        values.forEach((value) => select.add(new Option(labels[value] || value, value)));
        select.disabled = false;
    };

    const channelLabels = {release: 'Release', snapshot: 'Snapshot', dev: 'Dev', wip: 'WIP'};
    const platformLabel = (value) => value.charAt(0).toUpperCase() + value.slice(1);

    const resolveArtifact = async () => {
        resetResult();
        const selectedPlatform = platform.value;
        const selectedChannel = channel.value;
        const selectedGame = gameRequired ? game.value : '';
        if (!project || !selectedPlatform || !selectedChannel || (gameRequired && !selectedGame)) return;

        const sequence = resolveSequence;
        status.textContent = 'Finding build…';
        const params = new URLSearchParams({platform: selectedPlatform, channel: selectedChannel});
        if (selectedGame) params.set('game_version', selectedGame);

        try {
            const response = await fetch(`/api/v2/builds/${encodeURIComponent(project)}/resolve?${params.toString()}`, {
                headers: {'Accept': 'application/json'},
                credentials: 'same-origin'
            });
            if (sequence !== resolveSequence) return;
            if (!response.ok) {
                status.textContent = response.status === 404 ? 'No matching build.' : 'Unable to resolve this build.';
                return;
            }
            const data = await response.json();
            if (sequence !== resolveSequence || !data.filename || !data.download) return;
            status.textContent = '';
            filename.textContent = data.filename;
            filename.hidden = false;
            download.href = data.download;
            download.removeAttribute('aria-disabled');
            download.removeAttribute('tabindex');
        } catch (_) {
            if (sequence === resolveSequence) status.textContent = 'Unable to resolve this build.';
        }
    };

    const selectedScopedVersion = () => gameRequired && game.value !== '?' ? game.value : '';

    const updateScopedFiles = () => {
        const matches = scopedFiles.filter(choice =>
            choice.engine === platform.value && choice.gameVersion === selectedScopedVersion());
        files.replaceChildren(...matches.map(choice => {
            const link = document.createElement('a');
            link.className = 'btn btn-primary';
            link.href = choice.href;
            link.textContent = 'Download';
            link.setAttribute('aria-label', 'Download ' + choice.file);
            const name = document.createElement('span');
            name.textContent = choice.file;
            const version = document.createElement('small');
            version.textContent = choice.version;
            const info = document.createElement('div');
            info.append(name, version);
            const item = document.createElement('div');
            item.className = 'build-download-dialog__file';
            item.append(info, link);
            return item;
        }));
    };

    const updateScopedPlatforms = () => {
        const ready = !gameRequired || game.value !== '';
        const engines = ready ? [...new Set(scopedFiles
            .filter(choice => choice.gameVersion === selectedScopedVersion())
            .map(choice => choice.engine))].sort(versionOrder.compare) : [];
        setOptions(platform, engines, Object.fromEntries(engines.map(engine => [engine, platformLabel(engine)])));
        platform.disabled = !ready;
        updateScopedFiles();
    };

    const openScoped = (choices, overview) => {
        scopedFiles = choices;
        resetResult();
        const versions = [...new Set(choices.map(choice => choice.gameVersion).filter(Boolean))]
            .sort((left, right) => versionOrder.compare(right, left));
        gameRequired = versions.length > 0;
        gameWrap.hidden = !gameRequired;
        hint.hidden = !overview || !gameRequired;
        channelWrap.hidden = true;
        actions.hidden = true;
        platformLabelElement.textContent = gameRequired ? 'Server engine' : 'Platform';
        if (gameRequired && choices.some(choice => choice.gameVersion === '')) versions.push('?');
        setOptions(game, versions, {'?': 'Not specified'});
        updateScopedPlatforms();
        dialog.showModal();
        (gameRequired ? game : platform).focus();
    };

    const openFor = async (href) => {
        const match = href.match(/^\/builds\/([^/]+)\/download$/);
        if (!match) return;
        scopedFiles = null;
        hint.hidden = true;
        project = decodeURIComponent(match[1]);
        channelWrap.hidden = false;
        actions.hidden = false;
        platformLabelElement.textContent = 'Platform';
        resetResult();
        const sequence = resolveSequence;
        setOptions(platform, []);
        setOptions(channel, []);
        setOptions(game, []);
        platform.disabled = true;
        channel.disabled = true;
        game.disabled = true;
        gameRequired = false;
        gameWrap.hidden = true;
        status.textContent = 'Loading…';
        dialog.showModal();

        try {
            const response = await fetch(`/api/v2/builds/${encodeURIComponent(project)}/options`, {
                headers: {'Accept': 'application/json'},
                credentials: 'same-origin'
            });
            if (!response.ok) throw new Error('options');
            const options = await response.json();
            if (sequence !== resolveSequence) return;
            setOptions(platform, Array.isArray(options.platforms) ? options.platforms : [], Object.fromEntries((options.platforms || []).map((value) => [value, platformLabel(value)])));
            setOptions(channel, Array.isArray(options.channels) ? options.channels : [], channelLabels);
            const versions = Array.isArray(options.game_versions) ? options.game_versions : [];
            gameRequired = versions.length > 0;
            gameWrap.hidden = !gameRequired;
            if (gameRequired) setOptions(game, versions);
            status.textContent = '';
        } catch (_) {
            if (sequence === resolveSequence) status.textContent = 'Unable to load download options.';
        }
    };

    document.querySelectorAll('[data-project-download]').forEach(link => {
        link.addEventListener('click', event => {
            if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            const choices = JSON.parse(link.dataset.projectDownload);
            if (choices.length === 0) return;
            event.preventDefault();
            opener = link;
            openScoped(choices, link.hasAttribute('data-project-download-overview'));
        });
    });

    document.querySelectorAll('a[href^="/builds/"][href$="/download"]').forEach((link) => {
        link.addEventListener('click', (event) => {
            const href = link.getAttribute('href') || '';
            if (!/^\/builds\/[^/]+\/download$/.test(href)) return;
            if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            opener = link;
            openFor(href);
        });
    });

    game.addEventListener('change', () => scopedFiles ? updateScopedPlatforms() : resolveArtifact());
    platform.addEventListener('change', () => scopedFiles ? updateScopedFiles() : resolveArtifact());
    channel.addEventListener('change', resolveArtifact);
    closeButtons.forEach((button) => button.addEventListener('click', () => dialog.close()));
    dialog.addEventListener('close', () => {
        project = '';
        scopedFiles = null;
        resetResult();
        opener?.focus();
    });
})();
