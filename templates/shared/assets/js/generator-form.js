// Live preview of the project generator form (GeneratorThemeInterface). It mirrors
// MinecraftVersionCatalog::resolve() and TemplateRenderer::normalizeInput() so problems
// show up while typing; the server validates everything again.
(() => {
    const root = document.querySelector('[data-generator]');
    if (!root) return;
    let config;
    try {
        config = JSON.parse(root.dataset.generator);
    } catch {
        return;
    }
    const form = root.querySelector('[data-generator-form]');
    const input = (name) => form.querySelector(`[data-gen-input="${name}"]`);
    const outputs = (name) => root.querySelectorAll(`[data-gen-out="${CSS.escape(name)}"]`);
    const write = (name, value) => outputs(name).forEach((node) => { node.textContent = value; });
    const versions = config.versions || [];
    const index = new Map(versions.map((entry, position) => [entry.mc, position]));
    const forbidden = (config.forbidden || []).map((word) => word.toLowerCase());
    const keywords = new Set(['abstract', 'assert', 'boolean', 'break', 'byte', 'case', 'catch', 'char', 'class', 'const',
        'continue', 'default', 'do', 'double', 'else', 'enum', 'extends', 'final', 'finally', 'float', 'for', 'goto', 'if',
        'implements', 'import', 'instanceof', 'int', 'interface', 'long', 'native', 'new', 'package', 'private', 'protected',
        'public', 'return', 'short', 'static', 'strictfp', 'super', 'switch', 'synchronized', 'this', 'throw', 'throws',
        'transient', 'try', 'void', 'volatile', 'while', 'true', 'false', 'null', 'var', 'yield', 'record', 'sealed',
        'permits', 'non', '_', 'as', 'fun', 'in', 'is', 'object', 'typealias', 'typeof', 'val', 'when']);
    const hasForbidden = (text) => forbidden.some((word) => word !== '' && text.toLowerCase().includes(word));
    const semver = /^(0|[1-9][0-9]*)\.(0|[1-9][0-9]*)\.(0|[1-9][0-9]*)(?:-[0-9A-Za-z-]+(?:\.[0-9A-Za-z-]+)*)?(?:\+[0-9A-Za-z-]+(?:\.[0-9A-Za-z-]+)*)?$/;

    const options = () => {
        const state = {};
        form.querySelectorAll('[data-gen-option]').forEach((box) => { state[box.dataset.genOption] = box.checked; });
        return state;
    };

    /** Same rules as MinecraftVersionCatalog::resolve(); versions are sorted ascending. */
    const resolve = (min, max, paper, spigot) => {
        if (!index.has(min) || !index.has(max)) throw new Error('Wybierz obie wersje Minecrafta z katalogu.');
        const low = index.get(min);
        const high = index.get(max);
        if (low > high) throw new Error('Najniższa wersja nie może być nowsza od najwyższej.');
        if (!paper && !spigot) throw new Error('Wybierz Paper, Spigot albo oba.');
        for (const edge of [min, max]) {
            const entry = versions[index.get(edge)];
            if (paper && entry.paper === null) throw new Error(`Paper nie ma API dla Minecrafta ${edge}.`);
            if (spigot && entry.spigot === null) throw new Error(`Spigot nie ma API dla Minecrafta ${edge}.`);
        }
        const range = versions.slice(low, high + 1);
        let adventure = versions[low].adventure;
        for (const entry of range) adventure ??= entry.adventure;
        for (const entry of [...versions].reverse()) adventure ??= entry.adventure;
        const nearest = (field) => versions.slice(low).find((entry) => entry[field] !== null)?.[field]
            ?? [...versions].reverse().find((entry) => entry[field] !== null)?.[field] ?? '—';
        return {
            'java.release': String(versions[low].java),
            'java.server': String(Math.max(...range.map((entry) => entry.java))),
            'paper.api': versions[low].paper ?? nearest('paper'),
            'spigot.api': versions[low].spigot ?? nearest('spigot'),
            'adventure.min': adventure ?? '—',
            api_version: versions[low].api,
            'mc.supported': range.map((entry) => entry.mc).join(', '),
        };
    };

    /** Facts worth knowing that do not block the form: Paper channels and a missing Folia server. */
    const versionNotes = (min, max, paper, folia) => {
        const notes = [];
        const low = versions[index.get(min)];
        const high = versions[index.get(max)];
        if (paper && low?.channel) notes.push(`Plugin skompiluje się z Paper API ${low.mc} w wersji ${low.channel}, które może się jeszcze zmienić.`);
        else if (paper && high?.channel) notes.push(`Paper ${high.mc} jest w wersji ${high.channel}; użyje go tylko serwer testowy.`);
        if (folia && high?.folia === false) notes.push(`Folia nie ma jeszcze serwera ${high.mc}, więc runFolia zadziała dopiero po jego wydaniu.`);
        return notes;
    };

    const packageProblem = (pkg) => {
        if (pkg.length > 120 || !/^[a-z][a-z0-9_]*(\.[a-z][a-z0-9_]*)+$/.test(pkg)) {
            return 'Pakiet: co najmniej dwa segmenty z małych liter, cyfr i _, np. pl.syntaxdevteam.plugin.';
        }
        const keyword = pkg.split('.').find((segment) => keywords.has(segment));
        if (keyword) return `Pakiet: „${keyword}” jest słowem kluczowym Javy lub Kotlina.`;
        return hasForbidden(pkg) ? 'Pakiet zawiera zastrzeżony tekst szablonu.' : '';
    };

    const optionProblems = (state) => {
        const problems = [];
        for (const option of config.options || []) {
            for (const required of option.requires || []) {
                if (state[option.id] && !state[required]) {
                    const label = (config.options.find((o) => o.id === required) || {}).label || required;
                    problems.push(`${option.label} wymaga opcji ${label}.`);
                }
            }
        }
        for (const group of config.requireAny || []) {
            if (!group.some((id) => state[id])) {
                problems.push('Wybierz co najmniej jedną z opcji: ' + group.map((id) => (config.options.find((o) => o.id === id) || {}).label || id).join(', ') + '.');
            }
        }
        return problems;
    };

    // Nodes either list the option combinations that contain them (real template tree)
    // or the options they need (prototype data).
    const updateTree = (state, name, id, packagePath) => {
        const enabled = (config.options || []).filter((option) => state[option.id]).map((option) => option.id);
        const key = enabled.length > 0 ? enabled.join('+') : '-';
        root.querySelectorAll('[data-gen-path]').forEach((node) => {
            if (node.dataset.genCombos !== undefined) {
                node.hidden = !node.dataset.genCombos.split(' ').includes(key);
            } else {
                const when = (node.dataset.genWhen || '').split(' ').filter(Boolean);
                node.hidden = !when.every((option) => state[option]);
            }
            node.textContent = node.dataset.genPath
                .replaceAll('{plugin.name}', name)
                .replaceAll('{plugin.id}', id)
                .replaceAll('{plugin.package_path}', packagePath);
        });
    };

    const status = form.querySelector('[data-gen-status]');
    const submit = form.querySelector('[data-gen-submit]');
    const versionNote = form.querySelector('[data-gen-version-note]');
    const serverDisabled = submit.disabled;
    const problemsList = root.querySelector('[data-gen-problems]');

    const refresh = () => {
        const problems = [];
        const name = input('name').value.trim();
        const nameValid = /^[A-Z][A-Za-z0-9]{2,31}$/.test(name) && !hasForbidden(name);
        const id = nameValid ? name.toLowerCase() : 'plugin';
        if (name !== '' && !nameValid) problems.push('Nazwa: wielka litera na początku, potem 2–31 liter lub cyfr.');
        write('id', nameValid ? id : '—');
        write('name', nameValid ? name : '—');

        const defaultPackage = (config.packagePrefix || '') + id;
        write('package-default', nameValid ? defaultPackage : (config.packagePrefix || '') + '<identyfikator>');
        const typedPackage = input('package').value.trim();
        const pkg = typedPackage !== '' ? typedPackage : defaultPackage;
        const pkgProblem = typedPackage !== '' ? packageProblem(typedPackage) : '';
        if (pkgProblem) problems.push(pkgProblem);
        write('package', nameValid || typedPackage !== '' ? pkg : '—');

        const description = input('description').value;
        const length = [...description.trim()].length;
        root.querySelector('[data-gen-count]').textContent = String(length);
        if (/\p{C}/u.test(description.trim()) || description.includes('@template') || length > 200) {
            problems.push('Opis: do 200 znaków, bez nowych linii i znaków sterujących.');
        }
        if (!semver.test(input('version').value.trim())) problems.push('Wersja startowa musi być w formacie SemVer, np. 0.1.0-DEV.');

        const repository = input('repository');
        write('repository', repository && repository.value ? repository.value : '—');

        const state = options();
        problems.push(...optionProblems(state));
        form.querySelectorAll('[data-gen-option]').forEach((box) => {
            const option = (config.options || []).find((o) => o.id === box.dataset.genOption);
            const missing = (option?.requires || []).some((required) => !state[required]);
            box.disabled = missing && !box.checked;
        });

        const platforms = config.platforms || {};
        const paper = Boolean(state[platforms.paper]);
        const spigot = Boolean(state[platforms.spigot]);
        const min = input('min');
        const max = input('max');
        let values = null;
        try {
            values = resolve(min.value, max.value, paper, spigot);
        } catch (error) {
            problems.push(error.message);
        }
        for (const key of ['java.release', 'java.server', 'paper.api', 'spigot.api', 'adventure.min', 'api_version', 'mc.supported']) {
            write(key, values ? values[key] : '—');
        }
        const notes = values ? versionNotes(min.value, max.value, paper, Boolean(state[platforms.folia])) : [];
        versionNote.textContent = notes.join(' ');
        versionNote.hidden = notes.length === 0;
        outputs('paper.api').forEach((node) => node.classList.toggle('is-unused', !paper));
        outputs('spigot.api').forEach((node) => node.classList.toggle('is-unused', !spigot));
        updateTree(state, nameValid ? name : 'Plugin', id, pkg.replaceAll('.', '/'));

        problemsList.replaceChildren(...problems.map((text) => Object.assign(document.createElement('li'), { textContent: text })));
        const incomplete = name === '' || description.trim() === '' || !repository || repository.value === '';
        submit.disabled = serverDisabled || problems.length > 0 || incomplete;
        status.classList.toggle('is-error', problems.length > 0);
        status.classList.toggle('is-ok', problems.length === 0 && !incomplete);
        status.textContent = problems.length > 0
            ? `Do poprawy: ${problems.length}.`
            : (incomplete ? 'Uzupełnij nazwę, opis i repozytorium.' : 'Gotowe do wygenerowania.');
    };

    form.addEventListener('input', refresh);
    form.addEventListener('change', refresh);
    form.addEventListener('submit', (event) => {
        refresh();
        if (submit.disabled) {
            event.preventDefault();
            return;
        }
        submit.disabled = true;
        submit.textContent = 'Wysyłanie…';
    });
    refresh();
})();
