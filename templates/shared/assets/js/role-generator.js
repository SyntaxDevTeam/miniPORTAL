/* Role generator page (docs/ROLE_GENERATOR.md). Logic: role-generator-core.js. Catalog and
   roles text is always inserted as text, never as HTML. */
(function () {
    'use strict';
    const root = document.getElementById('role-generator');
    const core = window.RoleGeneratorCore;
    if (!root || !core) return;

    const config = JSON.parse(root.dataset.config || '{}');
    const $ = (id) => document.getElementById(id);
    const el = (tag, props, children) => {
        const node = document.createElement(tag);
        Object.entries(props || {}).forEach(([key, value]) => {
            if (value === undefined || value === null || value === false) return;
            if (key === 'text') node.textContent = value;
            else if (key === 'className') node.className = value;
            else if (key.startsWith('on')) node.addEventListener(key.slice(2), value);
            else if (key === 'dataset') Object.assign(node.dataset, value);
            else node.setAttribute(key, value === true ? '' : value);
        });
        (children || []).forEach((child) => { if (child !== null && child !== undefined) node.append(child); });
        return node;
    };

    // --- texts ---------------------------------------------------------------------------
    const TEXT = {
        pl: {
            title: 'Generator ról',
            lead: 'Zaznacz, co może każda ranga na Twoim serwerze w pluginie SyntaxDevTeam. Dostaniesz komendy LuckPerms dla grup, a dla pluginów z rolami (FoundationX i pluginy SDT z roles.yml) także gotowy plik roles.yml – wtedy grupa dostaje rolę jedną komendą.',
            step1: 'Wybierz plugin i wersję', step2: 'Zaznacz uprawnienia dla ról', step3: 'Skopiuj komendy na serwer', step3_roles: 'Pobierz roles.yml i skopiuj komendy',
            'source.title': 'Katalog uprawnień',
            'source.hint': 'Katalog to lista wszystkich uprawnień jednej wersji pluginu. Wybierz plugin i wersję albo wczytaj permissions.json z pliku lub linku.',
            'source.published': 'Plugin i wersja', 'source.none': 'Brak opublikowanych katalogów', 'source.file': 'Plik permissions.json',
            'source.url': 'Link do permissions.json', 'source.load': 'Wczytaj', 'source.hosts': 'Dozwolone serwery',
            'source.project_page': 'Strona projektu {name}: opis, pobieranie, dokumentacja',
            'roles.title': 'Role',
            'roles.hint': 'Rola to paczka uprawnień. „Bazuje na” najpierw kopiuje inną rolę, potem działają własne zaznaczenia roli. Zacznij od gotowych ról albo dodaj własną.',
            'roles.new_label': 'Nazwa nowej roli', 'roles.add': 'Dodaj rolę', 'roles.import': 'Otwórz roles.yml',
            'roles.reset': 'Zacznij od nowa z gotowych ról',
            'problems.title': 'Do sprawdzenia',
            'matrix.title': 'Uprawnienia', 'matrix.search': 'Szukaj uprawnień', 'matrix.search_placeholder': 'home, /tp, ekonomia…',
            'matrix.filter': 'Pokaż', 'matrix.expand': 'Rozwiń wszystkie kategorie', 'matrix.collapse': 'Zwiń wszystkie kategorie',
            'filter.all': 'Wszystkie uprawnienia', 'filter.granted': 'Nadane przez którąś rolę', 'filter.op': 'Domyślnie tylko dla operatorów',
            'filter.defaults': 'Domyślnie dla każdego gracza',
            'legend.own': 'nadane przez tę rolę', 'legend.inherited': 'z roli, na której bazuje', 'legend.removed': 'odebrane przez tę rolę',
            'legend.none': 'brak', 'legend.all': 'każdy gracz ma, chyba że rola odbierze', 'legend.op': 'tylko operatorzy, chyba że rola nada',
            'output.title': 'Wynik', 'output.yml_hint': 'Wgraj plik do plugins/FoundationX/roles.yml i wpisz /fx reload. Edytor w grze /fx roles czyta i zapisuje ten sam plik.', 'output.yml_hint_bundle': 'Wgraj plik do plugins/{plugin}/roles.yml i przeładuj plugin jego komendą reload. Każda rola to uprawnienie {prefix}<rola>.', 'output.download_for': 'Pobierz roles.yml ({plugin})',
            'output.download': 'Pobierz roles.yml', 'output.copy': 'Kopiuj', 'output.copied': 'Skopiowano',
            'output.lp_title': 'Komendy LuckPerms',
            'output.lp_hint': 'Wpisz je w konsoli serwera. Każda daje jednej grupie jej rolę; nazwę grupy ustawisz w karcie roli powyżej (puste = pomiń).',
            'output.create_groups': 'Utwórz też grupy (lp creategroup)',
            'output.lp_hint_groups': 'Wpisz je w konsoli serwera. Każda rola staje się grupą LuckPerms: „Bazuje na” to grupa nadrzędna (parent), a zaznaczenia to uprawnienia grupy. Nazwę grupy ustawisz w karcie roli (puste = pomiń).',
            'server.title': 'Pluginy na serwerze', 'server.add': 'Dodaj plugin',
            'server.hint': 'Role są wspólne dla wszystkich pluginów (te same grupy LuckPerms); każdy plugin ma swoją tabelę uprawnień. Wynik zawiera komendy dla wszystkich.',
            'server.remove': 'Usuń {plugin} z serwera', 'server.show': 'Pokaż uprawnienia {plugin}',
            'server.added': 'Dodano {plugin} {version}. Role są wspólne; nowe role z jego szablonów dopisano do listy.',
            'note.overlap': '{count} uprawnień jest w kilku katalogach naraz (np. {node}: {plugins}) – w LuckPerms wygrywa ostatnia komenda.',
            'note.explicit': 'Grupa roli „{role}”: {count} uprawnień ustawiono wprost, bo LuckPerms rozstrzygnąłby je inaczej niż pokazuje tabela.',
            'note.parent_without_group': 'Rola „{role}” bazuje na „{include}”, która nie ma grupy – jej uprawnienia dopisano wprost do grupy „{role}”.',
            'upgrade.title': '{plugin}: katalog zaktualizowany z {from} do {to}. Twoje role zostały przeniesione.',
            'upgrade.title_renames': '{plugin}: zaktualizowano nazwy uprawnień w Twoich rolach.',
            'upgrade.added': 'Nowe uprawnienia w tej wersji: {count} (filtr „Nowe w tej wersji” pokaże je w tabeli).',
            'upgrade.added_to_role': 'Rola „{role}”: dopisano {node}, jak w gotowej roli.',
            'upgrade.taken_from_role': 'Rola „{role}”: dopisano odebranie {node}, jak w gotowej roli.',
            'upgrade.renamed': 'Rola „{role}”: {from} → {to}.',
            'upgrade.removed': 'Usunięte z pluginu: {nodes}.',
            'upgrade.prune': 'Usuń wpisy, których nie ma w tej wersji', 'upgrade.pruned': 'Usunięto wpisy: {count}.',
            'upgrade.close': 'Rozumiem',
            'yaml.renamed': 'Zaktualizowano nazwy uprawnień: {count}.',
            'badge.new': 'nowe', 'legend.new': 'nowe w tej wersji pluginu', 'filter.new': 'Nowe w tej wersji',
            'default.not_op': 'nie-op', 'default.none': 'nikt', 'default.not_op_title': 'Domyślnie: każdy gracz poza operatorami', 'default.none_title': 'Domyślnie: nikt, nawet operator',
            'output.private': 'Wszystko dzieje się w Twojej przeglądarce; role są zapamiętane tylko w jej pamięci.',
            'output.empty_lp': '# Brak ról z nazwą grupy',
            'catalog.loading': 'Wczytywanie katalogu…',
            'catalog.loaded': '{plugin} {version}: {permissions} uprawnień w {categories} kategoriach.',
            'catalog.error': 'Nie udało się wczytać katalogu: {reason}',
            'catalog.restored': 'Przywrócono role zapisane w tej przeglądarce.',
            'catalog.not_object': 'plik nie jest katalogiem uprawnień', 'catalog.schema': 'nieobsługiwana wersja formatu (schema {detail}); odśwież stronę albo użyj nowszego katalogu',
            'catalog.permissions': 'katalog nie zawiera uprawnień', 'catalog.prefix': 'nieprawidłowy prefiks ról',
            'catalog.json': 'plik nie jest poprawnym JSON-em', 'catalog.http': 'serwer odpowiedział błędem',
            'url.host': 'ten adres nie jest na liście dozwolonych serwerów (tylko https)', 'url.status': 'pod tym adresem nie ma pliku',
            'url.catalog': 'pod tym adresem nie ma poprawnego katalogu', 'url.redirects': 'za dużo przekierowań',
            'url.rate': 'za dużo prób, spróbuj za kilka minut', 'url.origin': 'żądanie odrzucone',
            'role.name': 'Nazwa roli', 'role.node': 'Uprawnienie roli', 'role.includes': 'Bazuje na', 'role.includes_none': 'nic',
            'role.group': 'Grupa LuckPerms', 'role.copy': 'Wczytaj szablon…', 'role.delete': 'Usuń', 'role.entries': 'Wpisy roli (zaawansowane)',
            'role.entries_hint': 'Jeden wpis w linii, w kolejności: węzeł nadaje, -węzeł odbiera, prefiks.* to wszystkie uprawnienia {plugin} pod prefiksem, @defaults to domyślne. Uprawnienia innych pluginów też działają.',
            'role.apply': 'Zastosuj wpisy', 'role.summary': '{granted} nadanych, {removed} odebranych', 'role.other': ' · {count} spoza {plugin}',
            'role.delete_confirm': 'Usunąć rolę „{role}”? Inne role przestaną na niej bazować.',
            'role.invalid': 'Nazwa: małe litery, cyfry, _ i -, do 32 znaków, bez powtórzeń.',
            'role.grant_all': 'Nadaj całą kategorię roli {role}', 'role.cell': '{role}: {node}',
            'cell.own': 'nadane', 'cell.inherited': 'z roli {source}', 'cell.removed': 'odebrane', 'cell.removed_from': 'odebrane w roli {source}', 'cell.none': 'brak',
            'default.all': 'wszyscy', 'default.op': 'op', 'default.all_title': 'Domyślnie: każdy gracz', 'default.op_title': 'Domyślnie: tylko operatorzy',
            'matrix.empty': 'Żadne uprawnienie nie pasuje do wyszukiwania.',
            'matrix.count': '{count} uprawnień',
            'yaml.imported': 'Wczytano role z roles.yml: {count}.', 'yaml.replace': 'Zastąpić obecne role rolami z pliku?',
            'yaml.line': 'linia {line}: ', 'yaml.tab': 'znak tabulacji – YAML wymaga spacji', 'yaml.quote': 'niedomknięty cudzysłów',
            'yaml.top_level': 'pominięto klucz „{detail}” poza roles', 'yaml.roles_value': 'roles powinno zawierać role w kolejnych liniach',
            'yaml.unsupported': 'nieobsługiwany zapis „{detail}”', 'yaml.duplicate_role': 'rola „{detail}” powtórzona – użyto ostatniej',
            'yaml.unknown_key': 'pominięto nieznany klucz „{detail}”', 'yaml.not_a_list': '„{detail}” musi być listą – plugin odczyta je jako puste',
            'yaml.no_roles': 'w pliku nie ma sekcji roles:',
            'problem.invalid_name': 'Rola „{role}” ma nieprawidłową nazwę – plugin ją pominie.',
            'problem.unknown_include': 'Rola „{role}” bazuje na nieistniejącej roli „{include}”.',
            'problem.include_cycle': 'Rola „{role}” tworzy pętlę: {path}.',
            'problem.unknown_permission': 'Rola „{role}”: „{entry}” nie jest uprawnieniem tej wersji {plugin} – ten wpis zostanie pominięty.',
            'description.pl_only': 'Opisy uprawnień są na razie tylko po polsku.',
        },
        en: {
            title: 'Role generator',
            lead: 'Pick what each rank of your server may do in a SyntaxDevTeam plugin. You get the LuckPerms commands for your groups, and for plugins with roles (FoundationX and SDT plugins with roles.yml) also a ready roles.yml – then a group gets its role with one command.',
            step1: 'Choose the plugin and its version', step2: 'Tick permissions for each role', step3: 'Copy the commands for your server', step3_roles: 'Download roles.yml and copy the commands',
            'source.title': 'Permission catalog',
            'source.hint': 'The catalog lists every permission of one plugin version. Pick a plugin and version, or load permissions.json from a file or a link.',
            'source.published': 'Plugin and version', 'source.none': 'No published catalogs yet', 'source.file': 'permissions.json file',
            'source.url': 'Link to permissions.json', 'source.load': 'Load', 'source.hosts': 'Allowed hosts',
            'source.project_page': '{name} project page: description, downloads, documentation',
            'roles.title': 'Roles',
            'roles.hint': 'A role is a bundle of permissions. "Builds on" copies another role first; then the role\'s own ticks apply. Start from the ready roles or add your own.',
            'roles.new_label': 'New role name', 'roles.add': 'Add role', 'roles.import': 'Open roles.yml', 'roles.reset': 'Start again from the ready roles',
            'problems.title': 'Things to check',
            'matrix.title': 'Permissions', 'matrix.search': 'Search permissions', 'matrix.search_placeholder': 'home, /tp, economy…',
            'matrix.filter': 'Show', 'matrix.expand': 'Open all categories', 'matrix.collapse': 'Close all categories',
            'filter.all': 'All permissions', 'filter.granted': 'Granted by some role', 'filter.op': 'Operators only by default', 'filter.defaults': 'Every player by default',
            'legend.own': 'granted by this role', 'legend.inherited': 'comes from the role it builds on', 'legend.removed': 'taken away by this role',
            'legend.none': 'not granted', 'legend.all': 'every player has it unless a role takes it away', 'legend.op': 'operators only unless a role grants it',
            'output.title': 'Result', 'output.yml_hint': 'Put it in plugins/FoundationX/roles.yml and run /fx reload. The in-game editor /fx roles reads and writes the same file.', 'output.yml_hint_bundle': 'Put it in plugins/{plugin}/roles.yml and reload the plugin with its reload command. Each role is the permission {prefix}<role>.', 'output.download_for': 'Download roles.yml ({plugin})',
            'output.download': 'Download roles.yml', 'output.copy': 'Copy', 'output.copied': 'Copied',
            'output.lp_title': 'LuckPerms commands',
            'output.lp_hint': 'Run them in the server console. Each gives one group its role; set the group name of each role in its card above (empty = skip).',
            'output.create_groups': 'Also create the groups (lp creategroup)',
            'output.lp_hint_groups': 'Run them in the server console. Each role becomes a LuckPerms group: "Builds on" is its parent group and the ticks are the group\'s permissions. Set the group name in the role card (empty = skip).',
            'server.title': 'Plugins on the server', 'server.add': 'Add a plugin',
            'server.hint': 'Roles are shared by every plugin (the same LuckPerms groups); each plugin has its own permission table. The result has the commands for all of them.',
            'server.remove': 'Remove {plugin} from the server', 'server.show': 'Show the permissions of {plugin}',
            'server.added': 'Added {plugin} {version}. Roles are shared; new roles from its templates were added to the list.',
            'note.overlap': '{count} permissions are in more than one catalog (e.g. {node}: {plugins}) – in LuckPerms the last command wins.',
            'note.explicit': 'Group of role "{role}": {count} permissions are set directly, because LuckPerms would decide them differently from the table.',
            'note.parent_without_group': 'Role "{role}" builds on "{include}", which has no group – its permissions were added to the group "{role}" directly.',
            'upgrade.title': '{plugin}: catalog updated from {from} to {to}. Your roles were carried over.',
            'upgrade.title_renames': '{plugin}: permission names in your roles were updated.',
            'upgrade.added': 'New permissions in this version: {count} (the filter "New in this version" shows them in the table).',
            'upgrade.added_to_role': 'Role "{role}": added {node}, as in the ready role.',
            'upgrade.taken_from_role': 'Role "{role}": added taking away {node}, as in the ready role.',
            'upgrade.renamed': 'Role "{role}": {from} → {to}.',
            'upgrade.removed': 'Removed from the plugin: {nodes}.',
            'upgrade.prune': 'Remove entries this version does not have', 'upgrade.pruned': 'Entries removed: {count}.',
            'upgrade.close': 'Got it',
            'yaml.renamed': 'Permission names updated: {count}.',
            'badge.new': 'new', 'legend.new': 'new in this version of the plugin', 'filter.new': 'New in this version',
            'default.not_op': 'not op', 'default.none': 'nobody', 'default.not_op_title': 'Default: every player except operators', 'default.none_title': 'Default: nobody, not even operators',
            'output.private': 'Everything happens in your browser; your roles are kept only in this browser\'s storage.',
            'output.empty_lp': '# No role has a group name',
            'catalog.loading': 'Loading the catalog…',
            'catalog.loaded': '{plugin} {version}: {permissions} permissions in {categories} categories.',
            'catalog.error': 'The catalog could not be loaded: {reason}',
            'catalog.restored': 'Restored the roles saved in this browser.',
            'catalog.not_object': 'the file is not a permission catalog', 'catalog.schema': 'unsupported format version (schema {detail}); reload the page or use a newer catalog',
            'catalog.permissions': 'the catalog has no permissions', 'catalog.prefix': 'invalid role prefix',
            'catalog.json': 'the file is not valid JSON', 'catalog.http': 'the server returned an error',
            'url.host': 'this address is not on the list of allowed hosts (https only)', 'url.status': 'there is no file at this address',
            'url.catalog': 'there is no valid catalog at this address', 'url.redirects': 'too many redirects',
            'url.rate': 'too many attempts, try again in a few minutes', 'url.origin': 'request refused',
            'role.name': 'Role name', 'role.node': 'Role permission', 'role.includes': 'Builds on', 'role.includes_none': 'nothing',
            'role.group': 'LuckPerms group', 'role.copy': 'Load a template…', 'role.delete': 'Delete', 'role.entries': 'Role entries (advanced)',
            'role.entries_hint': 'One entry per line, in order: node grants, -node takes away, prefix.* is every {plugin} permission below the prefix, @defaults the defaults. Permissions of other plugins work too.',
            'role.apply': 'Apply entries', 'role.summary': '{granted} granted, {removed} taken away', 'role.other': ' · {count} outside {plugin}',
            'role.delete_confirm': 'Delete the role "{role}"? Other roles will stop building on it.',
            'role.invalid': 'Name: lowercase letters, digits, _ and -, up to 32 characters, not used yet.',
            'role.grant_all': 'Grant the whole category to {role}', 'role.cell': '{role}: {node}',
            'cell.own': 'granted', 'cell.inherited': 'from role {source}', 'cell.removed': 'taken away', 'cell.removed_from': 'taken away in role {source}', 'cell.none': 'not granted',
            'default.all': 'all', 'default.op': 'op', 'default.all_title': 'Default: every player', 'default.op_title': 'Default: operators only',
            'matrix.empty': 'No permission matches the search.',
            'matrix.count': '{count} permissions',
            'yaml.imported': 'Roles loaded from roles.yml: {count}.', 'yaml.replace': 'Replace the current roles with the roles from the file?',
            'yaml.line': 'line {line}: ', 'yaml.tab': 'tab character – YAML needs spaces', 'yaml.quote': 'unclosed quote',
            'yaml.top_level': 'skipped the key "{detail}" outside roles', 'yaml.roles_value': 'roles should hold the roles on the next lines',
            'yaml.unsupported': 'unsupported form "{detail}"', 'yaml.duplicate_role': 'role "{detail}" repeated – the last one is used',
            'yaml.unknown_key': 'skipped the unknown key "{detail}"', 'yaml.not_a_list': '"{detail}" must be a list – the plugin reads it as empty',
            'yaml.no_roles': 'the file has no roles: section',
            'problem.invalid_name': 'The role "{role}" has an invalid name – the plugin skips it.',
            'problem.unknown_include': 'The role "{role}" builds on "{include}", which does not exist.',
            'problem.include_cycle': 'The role "{role}" makes a loop: {path}.',
            'problem.unknown_permission': 'Role "{role}": "{entry}" is not a permission of this {plugin} version – the entry is skipped.',
            'description.pl_only': 'Permission descriptions are in Polish for now.',
        },
    };
    const storedLang = (() => { try { return localStorage.getItem('rg:lang'); } catch (e) { return null; } })();
    let lang = storedLang === 'pl' ? 'pl' : 'en';
    const t = (key, params) => String((TEXT[lang] && TEXT[lang][key]) ?? TEXT.en[key] ?? key)
        .replace(/\{(\w+)\}/g, (_, name) => (params && params[name] !== undefined ? String(params[name]) : ''));
    const pickText = (names) => (names && (names[lang] || names.pl || names.en)) || '';

    // --- state -----------------------------------------------------------------------------
    const state = {
        catalog: null, project: '', resolver: null, editor: null,
        roles: [], groups: {}, createGroups: false,
        search: '', filter: 'all', open: new Set(), resolved: null, newNodes: new Set(),
        source: '', parts: new Map(), // project -> the other plugins of the server (same fields as the active one)
    };
    const ACTIVE_FIELDS = ['catalog', 'project', 'resolver', 'editor', 'roles', 'newNodes', 'source', 'report'];
    const activePart = () => Object.fromEntries(ACTIVE_FIELDS.map((key) => [key, state[key]]));
    // every plugin of the server, in the order they were added, the active one included
    const serverParts = () => state.order.map((project) => (project === state.project ? activePart() : state.parts.get(project))).filter(Boolean);
    state.order = [];
    const rolesMode = () => state.catalog && state.catalog.mode === 'roles';
    const storageKey = () => 'rg:roles:' + (state.project || state.catalog.plugin.toLowerCase());
    const save = () => {
        try {
            serverParts().forEach((part) => localStorage.setItem('rg:roles:' + part.project, JSON.stringify({
                roles: part.roles, groups: state.groups, createGroups: state.createGroups, catalog: core.catalogSnapshot(part.catalog),
            })));
            const published = serverParts().filter((part) => part.source === 'published').map((part) => part.project);
            localStorage.setItem('rg:server', JSON.stringify({ projects: published, active: state.project }));
        } catch (e) { /* storage full or disabled: the page still works */ }
    };
    const restore = (key) => {
        try {
            const saved = JSON.parse(localStorage.getItem(key || storageKey()) || 'null');
            if (saved && Array.isArray(saved.roles)) {
                const roles = saved.roles.filter((role) => role && typeof role.name === 'string')
                    .map((role) => ({ name: role.name, include: (role.include || []).map(String), permissions: (role.permissions || []).map(String) }));
                const previous = saved.catalog && typeof saved.catalog.version === 'string' && Array.isArray(saved.catalog.nodes) ? saved.catalog : null;
                return { roles, previous, groups: saved.groups && typeof saved.groups === 'object' ? saved.groups : {}, createGroups: !!saved.createGroups };
            }
        } catch (e) { /* ignore broken storage */ }
        return null;
    };

    const status = (id, message, variant) => {
        const node = $(id);
        node.textContent = message;
        node.className = 'rg-status' + (variant ? ' is-' + variant : '');
    };

    function translateStatic() {
        root.setAttribute('lang', lang);
        root.querySelectorAll('[data-i18n]').forEach((node) => {
            const key = node.dataset.i18n;
            if (TEXT[lang][key] !== undefined) node.textContent = t(key);
        });
        root.querySelectorAll('[data-i18n-placeholder]').forEach((node) => { node.placeholder = t(node.dataset.i18nPlaceholder); });
        root.querySelectorAll('[data-lang]').forEach((button) => button.setAttribute('aria-pressed', String(button.dataset.lang === lang)));
    }

    // --- catalog -------------------------------------------------------------------------
    /** A plugin of the server from its catalog: roles saved in this browser, brought up to this version. */
    function buildPart(data, project, source) {
        let catalog;
        try {
            catalog = core.normalizeCatalog(data);
        } catch (error) {
            status('rg-catalog-status', t('catalog.error', { reason: t(error.code || 'catalog.json', { detail: error.detail }) }), 'error');
            return null;
        }
        const part = { catalog, project: project || catalog.plugin.toLowerCase(), source, report: null };
        part.resolver = core.createResolver(catalog);
        part.editor = core.createEditor(part.resolver);
        const restored = restore('rg:roles:' + part.project);
        part.restored = restored;
        if (!restored) {
            part.roles = core.fromTemplates(catalog);
        } else {
            // ConfigManager for roles: bring what this browser saved up to this catalog version.
            const upgraded = core.upgradeRoles(catalog, restored.roles, restored.previous);
            part.roles = upgraded.roles;
            part.report = upgraded.report;
        }
        part.newNodes = part.report && part.report.from && part.report.from !== catalog.version ? new Set(part.report.added)
            : new Set(catalog.permissions.filter((permission) => permission.since !== '' && permission.since === catalog.version).map((permission) => permission.node));
        return part;
    }

    /**
     * Puts a plugin on the server and shows it. `add` keeps the plugin shown so far; otherwise the
     * new catalog takes its place, unless the server already has this plugin (a version change).
     * Roles are one skeleton for the whole server; the new plugin's roles are merged into it.
     */
    function placePart(part, add) {
        if (state.catalog) {
            const keep = add || (state.order.includes(part.project) && part.project !== state.project);
            if (keep) state.parts.set(state.project, activePart());
            else if (part.project !== state.project) state.order[state.order.indexOf(state.project)] = part.project;
        }
        state.parts.delete(part.project);
        if (!state.order.includes(part.project)) state.order.push(part.project);
        const others = [...state.parts.values()];
        if (others.length === 0) {
            state.groups = part.restored ? part.restored.groups : {};
            state.createGroups = part.restored ? part.restored.createGroups : false;
        } else {
            const skeleton = core.mergeSkeleton(others[0].roles, part.roles);
            others.forEach((other) => { other.roles = core.alignRoles(skeleton, other.roles); });
            part.roles = core.alignRoles(skeleton, part.roles);
        }
        ACTIVE_FIELDS.forEach((key) => { state[key] = part[key]; });
        save();
    }

    function activate(project) {
        if (project === state.project || !state.parts.has(project)) return;
        const part = state.parts.get(project);
        state.parts.set(state.project, activePart());
        state.parts.delete(project);
        ACTIVE_FIELDS.forEach((key) => { state[key] = part[key]; });
        $('rg-upgrade').hidden = true;
        save();
        showActive();
    }

    function removePart(project) {
        if (state.order.length < 2) return;
        if (project === state.project) activate(state.order.find((item) => item !== project));
        state.parts.delete(project);
        state.order = state.order.filter((item) => item !== project);
        save();
        showActive();
    }

    function showActive() {
        if (state.filter === 'new' && state.newNodes.size === 0) { state.filter = 'all'; $('rg-filter').value = 'all'; }
        $('rg-filter').querySelector('option[value="new"]').hidden = state.newNodes.size === 0;
        $('rg-legend-new').hidden = state.newNodes.size === 0;
        applyMode();
        renderServer();
        render();
    }

    function useCatalog(data, project, add) {
        const part = buildPart(data, project, state.source);
        if (!part) return;
        const wasServer = state.order.length > 0 && add;
        placePart(part, add);
        showUpgrade(state.report);
        const catalog = state.catalog;
        let message = wasServer
            ? t('server.added', { plugin: catalog.plugin, version: catalog.version || '?' })
            : t('catalog.loaded', {
                plugin: catalog.plugin, version: catalog.version || '?',
                permissions: catalog.permissions.length, categories: catalog.categories.length,
            });
        if (part.restored) message += ' ' + t('catalog.restored');
        if (lang !== 'pl' && catalog.permissions.some((p) => !p.description[lang] && p.description.pl)) message += ' ' + t('description.pl_only');
        status('rg-catalog-status', message, 'success');
        ['rg-roles-card', 'rg-matrix-card', 'rg-output-card'].forEach((id) => { $(id).hidden = false; });
        showActive();
    }

    function renderServer() {
        const box = $('rg-server');
        const published = config.catalogs || [];
        const parts = serverParts();
        const addable = published.filter((entry) => !state.order.includes(entry.project) && entry.versions.length > 0);
        box.hidden = parts.length < 2 && addable.length === 0;
        if (box.hidden) return;
        $('rg-server-list').replaceChildren(...parts.map((part) => el('li', { className: part.project === state.project ? 'is-active' : '' }, [
            el('button', {
                type: 'button', className: 'rg-chip', text: part.catalog.plugin + ' ' + (part.catalog.version || ''),
                'aria-pressed': String(part.project === state.project), title: t('server.show', { plugin: part.catalog.plugin }),
                onclick: () => activate(part.project),
            }),
            parts.length > 1 ? el('button', {
                type: 'button', className: 'rg-chip-remove', text: '×', 'aria-label': t('server.remove', { plugin: part.catalog.plugin }),
                onclick: () => removePart(part.project),
            }) : null,
        ].filter(Boolean))));
        const select = $('rg-server-add');
        select.replaceChildren(el('option', { value: '', text: t('server.add') + '…' }),
            ...addable.map((entry) => el('option', { value: entry.project + '|' + entry.versions[0].version, text: entry.name + ' ' + entry.versions[0].version })));
        select.hidden = addable.length === 0;
    }

    function showProject() {
        // Only published catalogs know their project; a file or link has none.
        const entry = (config.catalogs || []).find((item) => item.project === state.project && state.source === 'published');
        const box = $('rg-project');
        box.hidden = !(entry && entry.url);
        if (box.hidden) return;
        const link = box.querySelector('a');
        link.href = entry.url;
        link.textContent = t('source.project_page', { name: entry.name });
        const icon = box.querySelector('img');
        icon.hidden = !entry.icon;
        if (entry.icon) icon.src = entry.icon;
    }

    function applyMode() {
        showProject();
        const roles = rolesMode();
        const yml = serverParts().some((part) => part.catalog.mode === 'roles');
        $('rg-eyebrow').textContent = serverParts().map((part) => part.catalog.plugin).join(' + ') + (yml ? ' · roles.yml' : '') + ' · LuckPerms';
        $('rg-yml-box').hidden = !yml;
        $('rg-roles-import').hidden = !roles;
        $('rg-output').classList.toggle('is-single', !yml);
        const step3 = root.querySelector('[data-i18n="step3"]');
        if (step3) step3.textContent = t(roles ? 'step3_roles' : 'step3');
        const hint = root.querySelector('[data-i18n="output.lp_hint"]');
        if (hint) hint.textContent = t(roles ? 'output.lp_hint' : 'output.lp_hint_groups');
    }

    function showUpgrade(report) {
        const box = $('rg-upgrade');
        const changed = report && (report.renamed.length || report.addedToRoles.length || report.removed.length
            || (report.from && report.from !== report.to && report.added.length));
        box.hidden = !changed;
        if (!changed) return;
        const plugin = state.catalog.plugin;
        box.querySelector('p').textContent = report.from && report.from !== report.to
            ? t('upgrade.title', { plugin, from: report.from, to: report.to }) : t('upgrade.title_renames', { plugin });
        const items = [];
        if (report.added.length) items.push(t('upgrade.added', { count: report.added.length }));
        report.addedToRoles.forEach((item) => items.push(t(item.granted ? 'upgrade.added_to_role' : 'upgrade.taken_from_role', item)));
        report.renamed.forEach((item) => items.push(t('upgrade.renamed', item)));
        if (report.removed.length) items.push(t('upgrade.removed', { nodes: report.removed.join(', ') }));
        box.querySelector('ul').replaceChildren(...items.map((text) => el('li', { text })));
        $('rg-prune').hidden = !state.resolver.resolve(state.roles).problems.some((problem) => problem.type === 'unknown_permission');
    }
    $('rg-upgrade-close').addEventListener('click', () => { $('rg-upgrade').hidden = true; });
    $('rg-prune').addEventListener('click', () => {
        const pruned = core.pruneUnknown(state.resolver, state.roles);
        $('rg-prune').hidden = true;
        change(pruned.roles);
        status('rg-roles-status', t('upgrade.pruned', { count: pruned.removed }), 'success');
    });

    async function loadPublished(value, add) {
        const [project, version] = value.split('|');
        if (!project || !version) return;
        status('rg-catalog-status', t('catalog.loading'));
        try {
            const url = config.api.catalog.replace('{project}', encodeURIComponent(project)).replace('{version}', encodeURIComponent(version));
            const response = await fetch(url, { headers: { Accept: 'application/json' } });
            if (!response.ok) throw Object.assign(new Error('http'), { code: 'catalog.http' });
            state.source = 'published';
            useCatalog(await response.json(), project, add);
        } catch (error) {
            status('rg-catalog-status', t('catalog.error', { reason: t(error.code || 'catalog.json') }), 'error');
        }
    }

    function readFile(input, onText) {
        const file = input.files && input.files[0];
        if (!file) return;
        if (file.size > 2 * 1024 * 1024) {
            status('rg-catalog-status', t('catalog.error', { reason: t('catalog.not_object') }), 'error');
            return;
        }
        file.text().then(onText);
        input.value = '';
    }

    $('rg-version').addEventListener('change', (event) => loadPublished(event.target.value));
    $('rg-server-add').addEventListener('change', (event) => {
        const value = event.target.value;
        event.target.value = '';
        if (value) loadPublished(value, true);
    });
    $('rg-catalog-file').addEventListener('change', (event) => readFile(event.target, (text) => {
        let data;
        try { data = JSON.parse(text); } catch (e) {
            status('rg-catalog-status', t('catalog.error', { reason: t('catalog.json') }), 'error');
            return;
        }
        state.source = 'file';
        useCatalog(data, '');
    }));
    $('rg-url-form').addEventListener('submit', async (event) => {
        event.preventDefault();
        const url = $('rg-catalog-url').value.trim();
        if (url === '') return;
        status('rg-catalog-status', t('catalog.loading'));
        try {
            const response = await fetch(config.api.import_url, {
                method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify({ url }),
            });
            const body = await response.json().catch(() => ({}));
            if (!response.ok) {
                const code = String(body.error || 'catalog.http').split(':')[0];
                throw Object.assign(new Error(code), { code });
            }
            state.source = 'link';
            useCatalog(body, '');
        } catch (error) {
            status('rg-catalog-status', t('catalog.error', { reason: t(error.code || 'catalog.http') }), 'error');
        }
    });

    // --- role changes ------------------------------------------------------------------------
    function change(roles) {
        state.roles = roles;
        state.parts.forEach((part) => { part.roles = core.alignRoles(roles, part.roles); });
        save();
        render();
    }

    $('rg-add-form').addEventListener('submit', (event) => {
        event.preventDefault();
        const input = $('rg-new-role');
        const name = input.value.trim().toLowerCase();
        if (!core.validName(name) || state.roles.some((role) => role.name === name)) {
            status('rg-roles-status', t('role.invalid'), 'error');
            input.focus();
            return;
        }
        input.value = '';
        status('rg-roles-status', '');
        change(state.editor.create(state.roles, { name, include: [], permissions: [] }));
    });

    $('rg-reset').addEventListener('click', () => {
        state.groups = {};
        const parts = serverParts();
        const skeleton = parts.reduce((merged, part) => core.mergeSkeleton(merged, core.fromTemplates(part.catalog)), []);
        state.parts.forEach((part) => { part.roles = core.alignRoles(skeleton, core.fromTemplates(part.catalog)); });
        change(core.alignRoles(skeleton, core.fromTemplates(state.catalog)));
    });

    $('rg-roles-file').addEventListener('change', (event) => readFile(event.target, (text) => {
        const parsed = core.parseRolesYml(text);
        const lines = parsed.warnings.map((warning) =>
            (warning.line > 0 ? t('yaml.line', { line: warning.line }) : '') + t(warning.code, { detail: warning.detail }));
        if (parsed.roles.length === 0) {
            status('rg-roles-status', lines.join(' · ') || t('yaml.no_roles'), 'error');
            return;
        }
        if (state.roles.length > 0 && !window.confirm(t('yaml.replace'))) return;
        state.groups = {};
        // a roles.yml from an older plugin version: renamed permissions get their new names
        const upgraded = core.upgradeRoles(state.catalog, parsed.roles, null);
        change(upgraded.roles);
        const notes = [t('yaml.imported', { count: parsed.roles.length })];
        if (upgraded.report.renamed.length) notes.push(t('yaml.renamed', { count: upgraded.report.renamed.length }));
        status('rg-roles-status', notes.concat(lines).join(' · '), lines.length ? 'warning' : 'success');
    }));

    // --- rendering ---------------------------------------------------------------------------
    function render() {
        state.resolved = state.resolver.resolve(state.roles);
        renderRoleCards();
        renderProblems();
        renderMatrix();
        renderOutput();
    }

    function renderRoleCards() {
        const container = $('rg-role-cards');
        const focused = document.activeElement && container.contains(document.activeElement) ? document.activeElement.dataset.focusKey : null;
        const fxPrefix = state.catalog.pluginPrefix;
        const cards = state.roles.map((role) => {
            const resolved = state.resolved.roles.get(role.name);
            let granted = 0;
            let removed = 0;
            let other = 0;
            if (resolved) resolved.children.forEach((value, node) => {
                if (value) granted++; else removed++;
                if (!node.startsWith(fxPrefix)) other++;
            });
            const nameInput = el('input', {
                value: role.name, maxlength: 32, 'aria-label': t('role.name'), dataset: { focusKey: 'name:' + role.name },
                onchange: (event) => {
                    const to = event.target.value.trim().toLowerCase();
                    const next = state.editor.rename(state.roles, role.name, to);
                    if (next === state.roles) {
                        event.target.value = role.name;
                        status('rg-roles-status', t('role.invalid'), 'error');
                        return;
                    }
                    if (state.groups[role.name] !== undefined) { state.groups[to] = state.groups[role.name]; delete state.groups[role.name]; }
                    state.parts.forEach((part) => { part.roles = part.roles.map((item) => (item.name === role.name ? { ...item, name: to } : item)); });
                    status('rg-roles-status', '');
                    change(next);
                },
            });
            const others = state.roles.filter((item) => item.name !== role.name);
            const includes = el('details', { className: 'rg-includes' }, [
                el('summary', { text: t('role.includes') + ': ' + (role.include.length ? role.include.join(', ') : t('role.includes_none')) }),
                el('div', {}, others.map((item) => el('label', { className: 'rg-check' }, [
                    el('input', {
                        type: 'checkbox', checked: role.include.includes(item.name),
                        onchange: (event) => {
                            const next = event.target.checked ? role.include.concat([item.name]) : role.include.filter((name) => name !== item.name);
                            change(state.editor.setIncludes(state.roles, role.name, next));
                        },
                    }),
                    ' ' + item.name,
                ]))),
            ]);
            const group = el('input', {
                value: state.groups[role.name] !== undefined ? state.groups[role.name] : role.name, maxlength: 36,
                'aria-label': t('role.group') + ' – ' + role.name, dataset: { focusKey: 'group:' + role.name },
                onchange: (event) => {
                    state.groups[role.name] = event.target.value.trim().toLowerCase();
                    event.target.setAttribute('aria-invalid', String(state.groups[role.name] !== '' && !core.validGroup(state.groups[role.name])));
                    save();
                    renderOutput();
                },
            });
            const copy = el('select', {
                'aria-label': t('role.copy'),
                onchange: (event) => {
                    const template = state.catalog.templates.find((item) => item.name === event.target.value);
                    if (template) change(state.editor.copy(state.roles, role.name, template));
                },
            }, [el('option', { value: '', text: t('role.copy') })].concat(state.catalog.templates.map((template) => el('option', { value: template.name, text: template.name }))));
            const entries = el('textarea', { rows: Math.min(12, Math.max(3, role.permissions.length + 1)), spellcheck: 'false', 'aria-label': t('role.entries') + ' – ' + role.name });
            entries.value = role.permissions.join('\n');
            const advanced = el('details', { className: 'rg-entries' }, [
                el('summary', { text: t('role.entries') + ' (' + role.permissions.length + ')' }),
                el('small', { className: 'rg-hint', text: t('role.entries_hint', { plugin: state.catalog.plugin }) }),
                entries,
                el('button', {
                    type: 'button', className: 'rg-button is-small', text: t('role.apply'),
                    onclick: () => change(state.editor.setEntries(state.roles, role.name, entries.value.split('\n'))),
                }),
            ]);
            return el('article', { className: 'rg-role' + (core.validName(role.name) ? '' : ' is-invalid') }, [
                el('div', { className: 'rg-role-head' }, [
                    nameInput,
                    el('button', {
                        type: 'button', className: 'rg-button is-ghost is-small is-danger', text: t('role.delete'),
                        onclick: () => { if (window.confirm(t('role.delete_confirm', { role: role.name }))) change(state.editor.delete(state.roles, role.name)); },
                    }),
                ]),
                rolesMode() ? el('code', { className: 'rg-role-node', title: t('role.node'), text: state.catalog.roleNodePrefix + role.name }) : null,
                el('p', { className: 'rg-role-summary', text: t('role.summary', { granted, removed }) + (other ? t('role.other', { count: other, plugin: state.catalog.plugin }) : '') }),
                includes,
                el('label', { className: 'rg-field is-compact' }, [el('span', { text: t('role.group') }), group]),
                copy,
                advanced,
            ]);
        });
        container.replaceChildren(...cards);
        if (focused) {
            const again = container.querySelector('[data-focus-key="' + CSS.escape(focused) + '"]');
            if (again) again.focus();
        }
    }

    function renderProblems() {
        const box = $('rg-problems');
        const list = box.querySelector('ul');
        const items = state.resolved.problems.map((problem) => el('li', {
            text: t('problem.' + problem.type, {
                role: problem.role, include: problem.include, entry: problem.entry, path: (problem.path || []).join(' → '), plugin: state.catalog.plugin,
            }),
        }));
        list.replaceChildren(...items);
        box.hidden = items.length === 0;
    }

    function matches(permission) {
        const query = state.search;
        if (query !== '') {
            const description = Object.values(permission.description).join(' ').toLowerCase();
            const node = permission.node.toLowerCase();
            const command = query.startsWith('/') ? query.slice(1) : query;
            if (!node.includes(command) && !description.includes(query)) return false;
        }
        if (state.filter === 'op') return permission.default === 'op';
        if (state.filter === 'defaults') return permission.default === 'all' || permission.default === 'not_op';
        if (state.filter === 'new') return state.newNodes.has(permission.node);
        if (state.filter === 'granted') {
            return state.roles.some((role) => {
                const resolved = state.resolved.roles.get(role.name);
                return resolved && resolved.children.get(permission.node) === true;
            });
        }
        return true;
    }

    function cell(role, permission) {
        const info = core.cellState(state.resolved, role.name, permission.node);
        const label = info.state === 'inherited' ? t('cell.inherited', { source: info.source })
            : info.state === 'removed' ? (info.source === role.name ? t('cell.removed') : t('cell.removed_from', { source: info.source }))
                : t('cell.' + info.state);
        const valid = core.validName(role.name);
        return el('td', { className: 'rg-cell-td' }, [el('button', {
            type: 'button',
            className: 'rg-cell is-' + info.state + (info.state === 'removed' && info.source !== role.name ? ' is-from-include' : ''),
            'aria-pressed': String(info.state === 'own' || info.state === 'inherited'),
            'aria-label': t('role.cell', { role: role.name, node: permission.node }) + ' – ' + label,
            title: label,
            disabled: !valid,
            text: info.state === 'removed' ? '✕' : (info.state === 'none' ? '' : '✓'),
            onclick: () => change(state.editor.toggle(state.roles, role.name, permission.node)),
        })]);
    }

    function renderMatrix() {
        const wrap = $('rg-matrix');
        const scroll = [wrap.scrollLeft, window.scrollY];
        const roles = state.roles;
        const head = el('thead', {}, [el('tr', {}, [
            el('th', { scope: 'col', className: 'rg-perm-col', text: t('matrix.title') }),
        ].concat(roles.map((role) => el('th', { scope: 'col', className: 'rg-role-col' }, [el('span', { text: role.name })]))))]);
        const bodies = [];
        let shown = 0;
        state.catalog.categories.forEach((category) => {
            const permissions = state.catalog.permissions.filter((permission) => permission.category === category.id && matches(permission));
            if (permissions.length === 0) return;
            shown += permissions.length;
            const open = state.open.has(category.id) || state.search !== '';
            const nodes = permissions.map((permission) => permission.node);
            const toggle = el('button', {
                type: 'button', className: 'rg-category-toggle', 'aria-expanded': String(open),
                onclick: () => {
                    if (state.open.has(category.id)) state.open.delete(category.id); else state.open.add(category.id);
                    renderMatrix();
                },
            }, [el('span', { className: 'rg-chevron', 'aria-hidden': 'true', text: open ? '▾' : '▸' }), ' ' + (pickText(category.name) || category.id || '—') + ' ',
                el('small', { text: t('matrix.count', { count: permissions.length }) })]);
            const groupRow = el('tr', { className: 'rg-category' }, [el('th', { scope: 'rowgroup' }, [toggle])].concat(roles.map((role) => {
                const resolved = state.resolved.roles.get(role.name);
                const count = nodes.filter((node) => resolved && resolved.children.get(node) === true).length;
                const box = el('input', {
                    type: 'checkbox', checked: count === nodes.length, disabled: !core.validName(role.name),
                    'aria-label': t('role.grant_all', { role: role.name }) + ': ' + (pickText(category.name) || category.id),
                    title: count + ' / ' + nodes.length,
                    onchange: (event) => change(state.editor.set(state.roles, role.name, nodes, event.target.checked)),
                });
                box.indeterminate = count > 0 && count < nodes.length;
                return el('td', { className: 'rg-cell-td' }, [box]);
            })));
            const rows = open ? permissions.map((permission) => el('tr', {}, [
                el('th', { scope: 'row', className: 'rg-perm' }, [
                    el('span', { className: 'rg-perm-line' }, [
                        el('code', { text: permission.node }),
                        el('b', {
                            className: 'rg-default is-' + permission.default, text: t('default.' + permission.default),
                            title: t('default.' + permission.default + '_title'),
                        }),
                        state.newNodes.has(permission.node) ? el('b', { className: 'rg-new', text: t('badge.new') }) : null,
                    ]),
                    el('span', { className: 'rg-perm-desc', text: pickText(permission.description) }),
                ]),
            ].concat(roles.map((role) => cell(role, permission))))) : [];
            bodies.push(el('tbody', { className: open ? 'is-open' : '' }, [groupRow].concat(rows)));
        });
        const table = el('table', { className: 'rg-matrix' }, [head].concat(bodies));
        wrap.replaceChildren(shown === 0 ? el('p', { className: 'rg-empty', text: t('matrix.empty') }) : table);
        wrap.scrollLeft = scroll[0];
        const allOpen = state.catalog.categories.every((category) => state.open.has(category.id));
        $('rg-expand').textContent = t(allOpen ? 'matrix.collapse' : 'matrix.expand');
    }

    function renderOutput() {
        const parts = serverParts();
        renderYmlBlocks(parts.filter((part) => part.catalog.mode === 'roles'));
        const { lines, notes } = core.serverCommands(parts, state.groups, { createGroups: state.createGroups });
        const prefixed = parts.length > 1;
        $('rg-lp').textContent = lines.length ? lines.join('\n') : t('output.empty_lp');
        const list = $('rg-lp-notes');
        list.replaceChildren(...notes.map((note) => el('li', {
            text: (prefixed && note.type !== 'overlap' && note.type !== 'parent_without_group' ? note.plugin + ': ' : '') + t('note.' + note.type, note),
        })));
        list.hidden = notes.length === 0;
        $('rg-create-groups').checked = state.createGroups;
    }

    $('rg-search').addEventListener('input', (event) => { state.search = event.target.value.trim().toLowerCase(); if (state.catalog) renderMatrix(); });
    $('rg-filter').addEventListener('change', (event) => { state.filter = event.target.value; if (state.catalog) renderMatrix(); });
    $('rg-expand').addEventListener('click', () => {
        const allOpen = state.catalog.categories.every((category) => state.open.has(category.id));
        state.open = allOpen ? new Set() : new Set(state.catalog.categories.map((category) => category.id));
        renderMatrix();
    });
    $('rg-create-groups').addEventListener('change', (event) => { state.createGroups = event.target.checked; save(); renderOutput(); });
    function download(name, text) {
        const url = URL.createObjectURL(new Blob([text], { type: 'text/yaml;charset=utf-8' }));
        const link = el('a', { href: url, download: name });
        document.body.append(link);
        link.click();
        link.remove();
        setTimeout(() => URL.revokeObjectURL(url), 1000);
    }

    async function copyFrom(button, target) {
        try {
            await navigator.clipboard.writeText(target.textContent);
            button.textContent = t('output.copied');
            setTimeout(() => { button.textContent = t('output.copy'); }, 1500);
        } catch (e) {
            const range = document.createRange();
            range.selectNodeContents(target);
            const selection = window.getSelection();
            selection.removeAllRanges();
            selection.addRange(range);
        }
    }

    /** One roles.yml per plugin with roles: each plugin reads its own plugins/<Plugin>/roles.yml. */
    function renderYmlBlocks(parts) {
        const several = parts.length > 1;
        $('rg-yml-list').replaceChildren(...parts.map((part) => {
            const catalog = part.catalog;
            const fx = catalog.roleNodePrefix === 'foundationx.role.';
            const text = core.renderRolesYml(part.roles, catalog);
            const code = el('pre', { className: 'rg-code', text, tabIndex: 0 });
            code.dataset.plugin = catalog.plugin;
            const get = el('button', { className: 'rg-button', type: 'button', text: several ? t('output.download_for', { plugin: catalog.plugin }) : t('output.download') });
            get.dataset.ymlDownload = catalog.plugin;
            get.addEventListener('click', () => download('roles.yml', text));
            const copy = el('button', { className: 'rg-button is-ghost', type: 'button', text: t('output.copy') });
            copy.addEventListener('click', () => copyFrom(copy, code));
            return el('div', { className: 'rg-yml' }, [
                el('h3', { text: several ? catalog.plugin + ' · roles.yml' : 'roles.yml' }),
                el('p', { className: 'rg-hint', text: fx ? t('output.yml_hint') : t('output.yml_hint_bundle', { plugin: catalog.plugin, prefix: catalog.roleNodePrefix }) }),
                el('div', { className: 'rg-actions' }, [get, copy]),
                code,
            ]);
        }));
    }

    root.querySelectorAll('[data-copy]').forEach((button) => button.addEventListener('click', () => copyFrom(button, $(button.dataset.copy))));
    root.querySelectorAll('[data-lang]').forEach((button) => button.addEventListener('click', () => {
        lang = button.dataset.lang;
        try { localStorage.setItem('rg:lang', lang); } catch (e) { /* ignore */ }
        translateStatic();
        if (state.catalog) { applyMode(); renderServer(); render(); }
    }));

    // --- start -------------------------------------------------------------------------------
    translateStatic();
    const select = $('rg-version');
    const wanted = config.project && config.version ? config.project + '|' + config.version
        : (config.project ? Array.from(select.options).find((option) => option.value.startsWith(config.project + '|'))?.value : '');
    const latest = (project) => {
        const entry = (config.catalogs || []).find((item) => item.project === project);
        return entry && entry.versions.length ? project + '|' + entry.versions[0].version : '';
    };
    let server = { projects: [], active: '' };
    try { server = JSON.parse(localStorage.getItem('rg:server') || 'null') || server; } catch (e) { /* ignore */ }
    const savedProjects = Array.isArray(server.projects) ? server.projects.filter((project) => latest(project) !== '') : [];
    const first = wanted && Array.from(select.options).some((option) => option.value === wanted) ? wanted
        : (savedProjects.includes(server.active) ? latest(server.active) : (savedProjects[0] ? latest(savedProjects[0]) : ''));
    if (first) select.value = first;
    (async () => {
        if (!select.value) return;
        await loadPublished(select.value);
        // the other plugins this browser had on the server, then back to the one asked for
        const shown = state.project;
        // a plugin from a link joins the plugins this browser already had on the server
        for (const project of savedProjects) {
            if (!state.order.includes(project)) await loadPublished(latest(project), true);
        }
        if (state.project !== shown) activate(shown);
        if (state.order.length > 1) {
            status('rg-catalog-status', t('catalog.loaded', {
                plugin: state.catalog.plugin, version: state.catalog.version || '?',
                permissions: state.catalog.permissions.length, categories: state.catalog.categories.length,
            }) + ' ' + t('catalog.restored'), 'success');
        }
    })();
})();
