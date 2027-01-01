/*
 * Role generator core (docs/ROLE_GENERATOR.md). No DOM: loaded by the page and by
 * tests/frontend/role-generator-core.cjs. The rules copy the plugin's own code
 * (FoundationX core/permission/Roles.kt: RoleResolver, RoleEditor; common/permission/RoleStore.kt),
 * so a roles.yml written here and one written by /fx roles are interchangeable.
 *
 * Two modes, picked by the catalog: "roles" (the plugin has its own role bundles, FoundationX:
 * roles.yml plus one LuckPerms command per group) and "luckperms" (any other plugin: every role
 * becomes a LuckPerms group with its own nodes and parents). upgradeRoles() keeps saved roles
 * current when a newer catalog arrives, the way ConfigManager keeps config.yml current.
 */
(function (root, factory) {
    'use strict';
    const api = factory();
    if (typeof module === 'object' && module.exports) {
        module.exports = api;
    } else {
        root.RoleGeneratorCore = api;
    }
})(typeof self !== 'undefined' ? self : this, function () {
    'use strict';

    const SUPPORTED_SCHEMA = 2;
    const SUPPORTED_SCHEMAS = [1, 2];
    const DEFAULTS = ['all', 'op', 'not_op', 'none'];
    const NAME = /^[a-z0-9_-]{1,32}$/;
    const GROUP = /^[a-z0-9_.-]{1,36}$/;

    const validName = (name) => typeof name === 'string' && NAME.test(name);

    /** Catalog (permissions.json, schema 1 or 2): returns a normalized copy or throws Error with a `code`. */
    function normalizeCatalog(data) {
        const fail = (code, detail) => {
            const error = new Error(code + (detail ? ': ' + detail : ''));
            error.code = code;
            error.detail = detail || '';
            throw error;
        };
        if (data === null || typeof data !== 'object' || Array.isArray(data)) fail('catalog.not_object');
        if (!SUPPORTED_SCHEMAS.includes(data.schema)) fail('catalog.schema', String(data.schema));
        const text = (value) => (typeof value === 'string' ? value : '');
        const names = (value) => {
            const out = {};
            if (value && typeof value === 'object' && !Array.isArray(value)) {
                Object.keys(value).forEach((key) => { if (typeof value[key] === 'string') out[key] = value[key]; });
            }
            return out;
        };
        const list = (value) => (Array.isArray(value) ? value.filter((item) => typeof item === 'string') : []);
        // Schema 1 is always FoundationX with its own roles; schema 2 has roles only when it names the prefix.
        const prefix = data.schema === 1 ? (text(data.roleNodePrefix) || 'foundationx.role.') : text(data.roleNodePrefix);
        if (prefix !== '' && !/^[a-z0-9_-]+\.([a-z0-9_.-]+\.)?$/.test(prefix)) fail('catalog.prefix', prefix);
        if (!Array.isArray(data.permissions) || data.permissions.length === 0) fail('catalog.permissions');
        const categories = (Array.isArray(data.categories) ? data.categories : [])
            .filter((category) => category && typeof category.id === 'string' && category.id !== '')
            .map((category) => ({ id: category.id, name: names(category.name) }));
        const known = new Set(categories.map((category) => category.id));
        const seen = new Set();
        const permissions = [];
        data.permissions.forEach((permission) => {
            if (!permission || typeof permission.node !== 'string' || permission.node === '' || seen.has(permission.node)) return;
            seen.add(permission.node);
            permissions.push({
                node: permission.node,
                category: known.has(permission.category) ? permission.category : '',
                default: DEFAULTS.includes(permission.default) ? permission.default : 'op',
                description: names(permission.description),
                since: text(permission.since),
                replaces: list(permission.replaces).filter((old) => old !== permission.node),
            });
        });
        // Old node -> its replacement; a node still in the catalog is never renamed away.
        const renames = new Map();
        permissions.forEach((permission) => permission.replaces.forEach((old) => {
            if (!seen.has(old) && !renames.has(old)) renames.set(old, permission.node);
        }));
        // The plugin's own namespace: wildcards and unknown-node checks apply only inside it.
        let namespace = /^[a-z0-9_-]{1,64}$/.test(text(data.namespace)) ? data.namespace : (prefix ? prefix.split('.')[0] : '');
        if (namespace === '') {
            const counts = new Map();
            permissions.forEach((permission) => {
                const first = permission.node.split('.')[0];
                counts.set(first, (counts.get(first) || 0) + 1);
            });
            namespace = [...counts.entries()].sort((a, b) => b[1] - a[1])[0][0];
        }
        if (permissions.some((permission) => permission.category === '')) {
            categories.push({ id: '', name: { pl: 'Pozostałe', en: 'Other' } });
        }
        const templates = (Array.isArray(data.templates) ? data.templates : [])
            .filter((template) => template && typeof template.name === 'string')
            .map((template) => ({ name: template.name, include: list(template.include), permissions: list(template.permissions) }));
        return {
            schema: data.schema,
            mode: prefix ? 'roles' : 'luckperms',
            plugin: text(data.plugin) || (data.schema === 1 ? 'FoundationX' : namespace),
            version: text(data.version),
            roleNodePrefix: prefix,
            defaultsToken: text(data.defaultsToken) || '@defaults',
            namespace,
            pluginPrefix: namespace + '.',
            renames,
            categories,
            permissions,
            templates,
        };
    }

    /** RoleResolver: includes, wildcards, @defaults and removals of a set of roles. */
    function createResolver(catalog) {
        const nodes = catalog.permissions.map((permission) => permission.node);
        const knownNodes = new Set(nodes);
        // What a player has without any group: Bukkit "true" and "not op".
        const defaults = catalog.permissions.filter((permission) => permission.default === 'all' || permission.default === 'not_op').map((permission) => permission.node);
        const fx = catalog.pluginPrefix;

        /** The nodes of one entry (without its minus), or null when it names no known plugin permission. */
        function expand(token) {
            if (token === catalog.defaultsToken) return defaults.slice();
            if (catalog.roleNodePrefix && token.startsWith(catalog.roleNodePrefix)) return [token];
            if (token.endsWith('.*') && token.startsWith(fx)) {
                const prefix = token.slice(0, -1);
                const matched = nodes.filter((node) => node.startsWith(prefix));
                return matched.length > 0 ? matched : null;
            }
            if (token.startsWith(fx)) return knownNodes.has(token) ? [token] : null;
            if (token.trim() === '' || /\s/.test(token)) return null;
            return [token];
        }

        function resolve(definitions) {
            const byName = new Map();
            const problems = [];
            definitions.forEach((definition) => {
                if (!validName(definition.name)) problems.push({ type: 'invalid_name', role: definition.name });
                else byName.set(definition.name, definition);
            });
            const done = new Map();
            const resolveRole = (name, path) => {
                if (done.has(name)) return done.get(name);
                const definition = byName.get(name);
                const children = new Map();
                const sources = new Map();
                (definition.include || []).forEach((include) => {
                    if (!byName.has(include)) {
                        problems.push({ type: 'unknown_include', role: name, include });
                    } else if (path.includes(include) || include === name) {
                        problems.push({ type: 'include_cycle', role: name, path: path.concat([name, include]) });
                    } else {
                        const included = resolveRole(include, path.concat([name]));
                        included.children.forEach((value, node) => {
                            children.set(node, value);
                            sources.set(node, included.sources.get(node) || include);
                        });
                    }
                });
                (definition.permissions || []).forEach((entry) => {
                    const text = String(entry).trim();
                    if (text === '') return;
                    const removes = text.startsWith('-');
                    const expanded = expand((removes ? text.slice(1) : text).trim());
                    if (expanded === null) {
                        problems.push({ type: 'unknown_permission', role: name, entry: text });
                        return;
                    }
                    expanded.forEach((node) => {
                        children.set(node, !removes);
                        sources.set(node, name);
                    });
                });
                const resolved = { name, children, sources };
                done.set(name, resolved);
                return resolved;
            };
            byName.forEach((_, name) => resolveRole(name, []));
            const roles = new Map();
            byName.forEach((_, name) => roles.set(name, done.get(name)));
            const unique = [];
            const keys = new Set();
            problems.forEach((problem) => {
                const key = JSON.stringify(problem);
                if (!keys.has(key)) { keys.add(key); unique.push(problem); }
            });
            return { roles, problems: unique };
        }

        return { expand, resolve };
    }

    /** What a cell of the editor shows: own grant, inherited grant, taken away, or nothing. */
    function cellState(resolved, role, node) {
        const result = resolved.roles.get(role);
        if (!result || !result.children.has(node)) return { state: 'none', source: '' };
        const source = result.sources.get(node) || role;
        if (result.children.get(node) === false) return { state: 'removed', source };
        return { state: source === role ? 'own' : 'inherited', source };
    }

    /** RoleEditor: each change returns new definitions and touches only the clicked nodes' entries. */
    function createEditor(resolver) {
        const clone = (role) => ({ name: role.name, include: role.include.slice(), permissions: role.permissions.slice() });
        const replace = (roles, changed) => roles.map((role) => (role.name === changed.name ? changed : role));
        const grants = (roles, role, node) => {
            const resolved = resolver.resolve(roles).roles.get(role);
            return !!resolved && resolved.children.get(node) === true;
        };
        const entryNode = (entry) => {
            const text = String(entry).trim();
            return (text.startsWith('-') ? text.slice(1) : text).trim();
        };
        function set(roles, role, nodes, granted) {
            const target = roles.find((item) => item.name === role);
            if (!target) return roles;
            const wanted = new Set(nodes);
            const cleaned = clone(target);
            cleaned.permissions = target.permissions.filter((entry) => !wanted.has(entryNode(entry)));
            const resolved = resolver.resolve(replace(roles, cleaned)).roles.get(role);
            const children = resolved ? resolved.children : new Map();
            const added = nodes.filter((node) => (children.get(node) === true) !== granted).map((node) => (granted ? node : '-' + node));
            cleaned.permissions = cleaned.permissions.concat(added);
            return replace(roles, cleaned);
        }
        return {
            grants,
            set,
            toggle: (roles, role, node) => set(roles, role, [node], !grants(roles, role, node)),
            copy(roles, role, source) {
                const target = roles.find((item) => item.name === role);
                if (!target) return roles;
                const names = new Set(roles.map((item) => item.name));
                return replace(roles, {
                    name: role,
                    include: source.include.filter((include) => names.has(include) && include !== role),
                    permissions: source.permissions.slice(),
                });
            },
            create(roles, role) {
                if (roles.some((item) => item.name === role.name) || !validName(role.name)) return roles;
                return roles.concat([{ name: role.name, include: (role.include || []).slice(), permissions: (role.permissions || []).slice() }]);
            },
            delete: (roles, role) => roles.filter((item) => item.name !== role)
                .map((item) => ({ name: item.name, include: item.include.filter((include) => include !== role), permissions: item.permissions.slice() })),
            /** Not in the plugin's editor: renames a role and every include of it. */
            rename(roles, from, to) {
                if (from === to || !validName(to) || roles.some((item) => item.name === to)) return roles;
                return roles.map((item) => ({
                    name: item.name === from ? to : item.name,
                    include: item.include.map((include) => (include === from ? to : include)),
                    permissions: item.permissions.slice(),
                }));
            },
            setIncludes(roles, role, include) {
                const names = new Set(roles.map((item) => item.name));
                const unique = [];
                include.forEach((name) => { if (names.has(name) && name !== role && !unique.includes(name)) unique.push(name); });
                const target = roles.find((item) => item.name === role);
                return target ? replace(roles, { name: role, include: unique, permissions: target.permissions.slice() }) : roles;
            },
            setEntries(roles, role, entries) {
                const target = roles.find((item) => item.name === role);
                const cleaned = entries.map((entry) => String(entry).trim()).filter((entry) => entry !== '');
                return target ? replace(roles, { name: role, include: target.include.slice(), permissions: cleaned }) : roles;
            },
        };
    }

    // roles.yml, written exactly as RoleStore.render in the plugin.
    const HEADER = [
        'FoundationX roles: bundles of permissions for the ranks of your server.',
        'Each role becomes the permission foundationx.role.<name>; give it to a group once, e.g.',
        '  lp group moderator permission set foundationx.role.moderator true',
        'and the group gets everything the role lists. Edit roles in game with /fx roles or here,',
        'then run /fx reload. The editor rewrites this file: this explanation stays, other comments do not.',
        '',
        '  include:      roles whose permissions this role gets as well',
        '  permissions:  applied in order after the includes:',
        '    "foundationx.home"             grants a permission (permissions of other plugins work too)',
        '    "-foundationx.near"            takes it away (the role sets it to false)',
        '    "foundationx.economy.admin.*"  every FoundationX permission below that prefix',
        '    "foundationx.*"                every FoundationX permission',
        '    "@defaults"                    every permission players have by default (kept up to date)',
        '',
        'Role names: a-z, 0-9, _ and -. A role taking a permission away wins only over defaults:',
        'a player in two roles that disagree gets an undefined result, so avoid such pairs.',
        '',
    ];

    const quote = (text) => '"' + String(text).replace(/\\/g, '\\\\').replace(/"/g, '\\"') + '"';
    // Role names that are not valid still come back as they were read (the plugin reports them);
    // quoting keeps such a key readable YAML.
    const key = (name) => (validName(name) ? name : quote(name));

    /**
     * Header of a plugin that registers roles through SyntaxCore RoleBundles: the same text the
     * Gradle plugin pl.syntaxdevteam.permission-catalog writes into the default roles.yml.
     */
    function bundleHeader(catalog) {
        const ns = catalog.namespace || String(catalog.roleNodePrefix).split('.')[0];
        const prefix = catalog.roleNodePrefix;
        const name = catalog.plugin;
        return [
            name + ' roles: bundles of permissions for the ranks of your server.',
            'Each role becomes the permission ' + prefix + '<name>; give it to a group once, e.g.',
            '  lp group moderator permission set ' + prefix + 'moderator true',
            'and the group gets everything the role lists. Edit this file (or build it with the role',
            'generator on https://syntaxdevteam.pl), then reload the plugin.',
            '',
            '  include:      roles whose permissions this role gets as well',
            '  permissions:  applied in order after the includes:',
            '    "' + ns + '.some.permission"   grants a permission (permissions of other plugins work too)',
            '    "-' + ns + '.some.permission"  takes it away (the role sets it to false)',
            '    "' + ns + '.admin.*"           every ' + name + ' permission below that prefix',
            '    "@defaults"                    every permission players have by default (kept up to date)',
            '',
            'Role names: a-z, 0-9, _ and -.',
        ];
    }

    /** [catalog]: the plugin of the file; without it (or for FoundationX) the FoundationX header. */
    function renderRolesYml(roles, catalog) {
        const fx = !catalog || !catalog.roleNodePrefix || catalog.roleNodePrefix === 'foundationx.role.';
        let out = (fx ? HEADER : bundleHeader(catalog)).map((line) => (line === '' ? '#' : '# ' + line)).join('\n') + '\n';
        out += 'roles:\n';
        roles.forEach((role) => {
            out += '  ' + key(role.name) + ':\n';
            if (role.include.length > 0) out += '    include: [' + role.include.map(quote).join(', ') + ']\n';
            if (role.permissions.length === 0) {
                out += '    permissions: []\n';
            } else {
                out += '    permissions:\n';
                role.permissions.forEach((entry) => { out += '      - ' + quote(entry) + '\n'; });
            }
        });
        return out;
    }

    /**
     * Reads roles.yml in the forms the plugin writes and people usually type: block or flow
     * lists, plain, single- or double-quoted strings, comments. Anything else becomes a warning
     * with its line number instead of a guess.
     */
    function parseRolesYml(text) {
        const warnings = [];
        const roles = [];
        const warn = (line, code, detail) => warnings.push({ line, code, detail: detail || '' });
        const lines = String(text).replace(/^﻿/, '').split(/\r?\n/);

        const stripComment = (line) => {
            let quoteChar = '';
            for (let i = 0; i < line.length; i++) {
                const c = line[i];
                if (quoteChar === '"') {
                    if (c === '\\') i++;
                    else if (c === '"') quoteChar = '';
                } else if (quoteChar === "'") {
                    if (c === "'" && line[i + 1] === "'") i++;
                    else if (c === "'") quoteChar = '';
                } else if (c === '"' || c === "'") {
                    quoteChar = c;
                } else if (c === '#' && (i === 0 || /\s/.test(line[i - 1]))) {
                    return line.slice(0, i);
                }
            }
            return line;
        };
        const scalar = (raw, lineNo) => {
            const value = raw.trim();
            if (value.startsWith('"')) {
                if (!value.endsWith('"') || value.length < 2) { warn(lineNo, 'yaml.quote'); return value.slice(1); }
                return value.slice(1, -1).replace(/\\(u[0-9a-fA-F]{4}|.)/g, (match, escape) => {
                    if (escape[0] === 'u' && escape.length === 5) return String.fromCharCode(parseInt(escape.slice(1), 16));
                    return { n: '\n', t: '\t', r: '\r', '0': '\0' }[escape] || escape;
                });
            }
            if (value.startsWith("'")) {
                if (!value.endsWith("'") || value.length < 2) { warn(lineNo, 'yaml.quote'); return value.slice(1); }
                return value.slice(1, -1).replace(/''/g, "'");
            }
            return value;
        };
        const splitFlow = (inner, lineNo) => {
            const items = [];
            let current = '';
            let quoteChar = '';
            for (let i = 0; i < inner.length; i++) {
                const c = inner[i];
                if (quoteChar !== '') {
                    current += c;
                    if (quoteChar === '"' && c === '\\') { current += inner[++i] || ''; continue; }
                    if (c === quoteChar) {
                        if (quoteChar === "'" && inner[i + 1] === "'") { current += inner[++i]; continue; }
                        quoteChar = '';
                    }
                } else if (c === '"' || c === "'") {
                    quoteChar = c;
                    current += c;
                } else if (c === ',') {
                    items.push(current);
                    current = '';
                } else {
                    current += c;
                }
            }
            items.push(current);
            return items.map((item) => item.trim()).filter((item) => item !== '').map((item) => scalar(item, lineNo));
        };
        const keyValue = (content) => {
            const match = /^("(?:[^"\\]|\\.)*"|'(?:[^']|'')*'|[^:"'][^:]*?)\s*:(?:\s+(.*)|)$/.exec(content);
            return match ? { key: match[1], value: match[2] === undefined ? '' : match[2].trim() } : null;
        };

        let inRoles = false;
        let sawRoles = false;
        let rolesIndent = -1;
        let roleIndent = -1;
        let fieldIndent = -1;
        let role = null;
        let field = null; // { name, list, indent }
        for (let i = 0; i < lines.length; i++) {
            const lineNo = i + 1;
            const raw = lines[i];
            if (/^\s*\t/.test(raw)) { warn(lineNo, 'yaml.tab'); continue; }
            const content = stripComment(raw).replace(/\s+$/, '');
            if (content.trim() === '' || content.trim() === '---') continue;
            const indent = content.length - content.trimStart().length;
            const body = content.trim();

            if (indent === 0) {
                field = null;
                role = null;
                const pair = keyValue(body);
                if (pair && scalar(pair.key, lineNo) === 'roles') {
                    inRoles = true;
                    sawRoles = true;
                    rolesIndent = -1;
                    if (pair.value !== '' && pair.value !== '{}') warn(lineNo, 'yaml.roles_value');
                } else {
                    inRoles = false;
                    warn(lineNo, 'yaml.top_level', pair ? scalar(pair.key, lineNo) : body);
                }
                continue;
            }
            if (!inRoles) continue;
            if (rolesIndent < 0) rolesIndent = indent;

            if (field && field.list && indent >= field.indent && body.startsWith('-')) {
                if (field.list === 'flow') { warn(lineNo, 'yaml.unsupported', body); continue; }
                const item = body.slice(1);
                if (item !== '' && !/^\s/.test(item)) { warn(lineNo, 'yaml.unsupported', body); continue; }
                field.target.push(scalar(item, lineNo));
                continue;
            }
            if (indent === rolesIndent) {
                field = null;
                const pair = keyValue(body);
                if (!pair) { warn(lineNo, 'yaml.unsupported', body); role = null; continue; }
                role = { name: scalar(pair.key, lineNo), include: [], permissions: [] };
                if (roles.some((item) => item.name === role.name)) {
                    warn(lineNo, 'yaml.duplicate_role', role.name);
                    const index = roles.findIndex((item) => item.name === role.name);
                    roles[index] = role;
                } else {
                    roles.push(role);
                }
                roleIndent = -1;
                if (pair.value !== '' && pair.value !== '{}') warn(lineNo, 'yaml.unsupported', body);
                continue;
            }
            if (!role || indent < rolesIndent) { warn(lineNo, 'yaml.unsupported', body); continue; }
            if (roleIndent < 0) roleIndent = indent;
            if (indent !== roleIndent) { warn(lineNo, 'yaml.unsupported', body); continue; }
            const pair = keyValue(body);
            if (!pair) { warn(lineNo, 'yaml.unsupported', body); continue; }
            const name = scalar(pair.key, lineNo);
            if (name !== 'include' && name !== 'permissions') {
                warn(lineNo, 'yaml.unknown_key', name);
                field = null;
                continue;
            }
            const target = [];
            role[name] = target;
            fieldIndent = indent;
            if (pair.value === '') {
                field = { name, list: 'block', indent: fieldIndent, target };
            } else if (pair.value.startsWith('[')) {
                if (!pair.value.endsWith(']')) { warn(lineNo, 'yaml.unsupported', body); field = null; continue; }
                splitFlow(pair.value.slice(1, -1), lineNo).forEach((item) => target.push(item));
                field = { name, list: 'flow', indent: fieldIndent, target };
            } else {
                // A single string is not a list: the plugin's getStringList reads it as empty.
                warn(lineNo, 'yaml.not_a_list', name);
                field = null;
            }
        }
        if (!sawRoles) warn(0, 'yaml.no_roles');
        return { roles, warnings };
    }

    /** LuckPerms commands that give each group its role (groups: role -> group name, '' skips). */
    function luckPermsCommands(roles, groups, options) {
        const prefix = (options && options.prefix) || 'foundationx.role.';
        const create = !!(options && options.createGroups);
        const lines = [];
        roles.forEach((role) => {
            if (!validName(role.name)) return;
            const group = String(groups && groups[role.name] !== undefined ? groups[role.name] : role.name).trim().toLowerCase();
            if (!GROUP.test(group)) return;
            if (create) lines.push('lp creategroup ' + group);
            lines.push('lp group ' + group + ' permission set ' + prefix + role.name + ' true');
        });
        return lines;
    }

    const validGroup = (group) => GROUP.test(String(group).trim().toLowerCase());

    const splitEntry = (entry) => {
        const text = String(entry).trim();
        const removes = text.startsWith('-');
        return { removes, token: (removes ? text.slice(1) : text).trim() };
    };
    const groupName = (groups, role) => {
        const group = String(groups && groups[role] !== undefined ? groups[role] : role).trim().toLowerCase();
        return GROUP.test(group) ? group : '';
    };

    /**
     * Mode "luckperms": every role with a group name becomes a LuckPerms group. Includes become
     * parents, the role's own entries become nodes (wildcards stay wildcards, so permissions a
     * later version adds under them are covered too). LuckPerms decides differently from the
     * generator (an exact node beats a wildcard, own nodes beat parents, two parents that
     * disagree are a coin toss, a role without a group is no parent at all), so the result is
     * checked node by node against the resolver and every difference gets an explicit node:
     * the server ends up with exactly what the matrix shows.
     * Returns { lines, notes }; notes are things the user should know (e.g. explicit fixes).
     */
    function luckPermsGroupCommands(catalog, resolver, roles, groups, options) {
        const create = !!(options && options.createGroups);
        const resolved = resolver.resolve(roles);
        const byName = new Map(roles.filter((role) => resolved.roles.has(role.name)).map((role) => [role.name, role]));
        const catalogNodes = catalog.permissions.map((permission) => permission.node);
        const lp = new Map(); // role -> { group, parents, own: [{token, value}], map }

        const ownEntries = (role) => {
            const emitted = [];
            role.permissions.forEach((entry) => {
                const { removes, token } = splitEntry(entry);
                if (token === '') return;
                const expanded = resolver.expand(token);
                if (expanded === null) return; // reported as a problem; the plugin skips it too
                const tokens = token === catalog.defaultsToken ? expanded : [token];
                tokens.forEach((item) => {
                    const wildcard = item.endsWith('.*') ? item.slice(0, -1) : null;
                    for (let i = emitted.length - 1; i >= 0; i--) {
                        const earlier = emitted[i].token;
                        if (earlier === item || (wildcard && earlier !== item && earlier.startsWith(wildcard))) emitted.splice(i, 1);
                    }
                    emitted.push({ token: item, value: !removes });
                });
            });
            return emitted;
        };
        // LuckPerms lookup: exact node, then the closest wildcard above it.
        const lookup = (map, node) => {
            if (map.has(node)) return map.get(node);
            const parts = node.split('.');
            for (let i = parts.length - (node.endsWith('.*') ? 2 : 1); i > 0; i--) {
                const wildcard = parts.slice(0, i).join('.') + '.*';
                if (map.has(wildcard)) return map.get(wildcard);
            }
            return undefined;
        };
        const build = (name) => {
            if (lp.has(name)) return lp.get(name);
            const role = byName.get(name);
            const entry = { group: groupName(groups, name), parents: [], own: ownEntries(role), map: new Map(), fixed: 0 };
            lp.set(name, entry);
            // what the group inherits: nodes of every parent; disagreeing parents give "conflict"
            const inherited = new Map();
            role.include.forEach((include) => {
                if (!byName.has(include) || include === name) return;
                const parent = build(include);
                if (parent.group === '' || entry.group === '') return;
                if (!entry.parents.includes(parent.group)) entry.parents.push(parent.group);
                parent.map.forEach((value, node) => {
                    inherited.set(node, inherited.has(node) && inherited.get(node) !== value ? 'conflict' : value);
                });
            });
            const ownMap = new Map(entry.own.map((item) => [item.token, item.value]));
            const effective = () => {
                const map = new Map(inherited);
                ownMap.forEach((value, node) => map.set(node, value));
                return map;
            };
            const wanted = resolved.roles.get(name).children;
            const domain = new Set(catalogNodes.concat([...wanted.keys()]));
            let map = effective();
            domain.forEach((node) => {
                const want = wanted.get(node);
                if (want === undefined) return;
                if (lookup(map, node) !== want) {
                    ownMap.set(node, want);
                    entry.own.push({ token: node, value: want });
                    entry.fixed++;
                }
            });
            map = effective();
            entry.map = map;
            return entry;
        };
        byName.forEach((_, name) => build(name));

        const lines = [];
        const notes = [];
        const active = [...byName.keys()].filter((name) => validName(name) && lp.get(name).group !== '');
        if (create) active.forEach((name) => lines.push('lp creategroup ' + lp.get(name).group));
        active.forEach((name) => {
            const entry = lp.get(name);
            entry.parents.forEach((parent) => lines.push('lp group ' + entry.group + ' parent add ' + parent));
            entry.own.forEach((item) => lines.push('lp group ' + entry.group + ' permission set ' + item.token + ' ' + item.value));
            // renamed permissions: take the old node away so the group does not keep both
            catalog.renames.forEach((to, from) => {
                if (entry.own.some((item) => item.token === to)) lines.push('lp group ' + entry.group + ' permission unset ' + from);
            });
            if (entry.fixed > 0) notes.push({ type: 'explicit', role: name, count: entry.fixed });
            byName.get(name).include.forEach((include) => {
                if (lp.has(include) && lp.get(include).group === '') notes.push({ type: 'parent_without_group', role: name, include });
            });
        });
        return { lines, notes };
    }

    /**
     * ConfigManager for roles: brings roles saved for an older catalog up to this one without
     * touching the user's choices. Renamed permissions are rewritten (catalog "replaces"); when the
     * previous catalog is known ({version, nodes}), permissions new in this version that the ready
     * role of the same name has are added to that role, unless the role already decides them.
     * Removed permissions are only reported; pruneUnknown() drops them on request.
     */
    function upgradeRoles(catalog, roles, previous) {
        const report = { from: (previous && previous.version) || '', to: catalog.version, renamed: [], added: [], addedToRoles: [], removed: [] };
        let out = roles.map((role) => ({
            name: role.name,
            include: role.include.slice(),
            permissions: role.permissions.map((entry) => {
                const { removes, token } = splitEntry(entry);
                const to = catalog.renames.get(token);
                if (!to) return entry;
                report.renamed.push({ role: role.name, from: token, to });
                return (removes ? '-' : '') + to;
            }),
        }));
        if (previous && Array.isArray(previous.nodes) && previous.version !== catalog.version) {
            const before = new Set(previous.nodes);
            const now = new Set(catalog.permissions.map((permission) => permission.node));
            const renamedTo = new Set();
            catalog.renames.forEach((to, from) => { if (before.has(from)) renamedTo.add(to); });
            report.added = catalog.permissions.map((permission) => permission.node).filter((node) => !before.has(node) && !renamedTo.has(node));
            report.removed = previous.nodes.filter((node) => !now.has(node) && !catalog.renames.has(node));
            const added = new Set(report.added);
            const resolver = createResolver(catalog);
            catalog.templates.forEach((template) => {
                const index = out.findIndex((role) => role.name === template.name);
                if (index < 0) return;
                const current = resolver.resolve(out).roles.get(template.name);
                const extra = [];
                template.permissions.forEach((entry) => {
                    const { removes, token } = splitEntry(entry);
                    if (!added.has(token) || (current && current.children.has(token))) return;
                    extra.push((removes ? '-' : '') + token);
                    report.addedToRoles.push({ role: template.name, node: token, granted: !removes });
                });
                if (extra.length > 0) {
                    out = out.map((role, i) => (i === index ? { name: role.name, include: role.include, permissions: role.permissions.concat(extra) } : role));
                }
            });
        }
        return { roles: out, report };
    }

    /** Drops entries that name no permission of this catalog version (what the plugin would skip). */
    function pruneUnknown(resolver, roles) {
        let removed = 0;
        const out = roles.map((role) => ({
            name: role.name,
            include: role.include.slice(),
            permissions: role.permissions.filter((entry) => {
                const { token } = splitEntry(entry);
                if (token === '' || resolver.expand(token) !== null) return true;
                removed++;
                return false;
            }),
        }));
        return { roles: out, removed };
    }

    /** What upgradeRoles needs to know about a catalog later on. */
    const catalogSnapshot = (catalog) => ({ version: catalog.version, nodes: catalog.permissions.map((permission) => permission.node) });

    // --- several plugins on one server -----------------------------------------------------
    // A server has one set of roles: names and includes are shared by every plugin (a LuckPerms
    // group and its parents are the same for all of them); each plugin keeps its own permissions.

    /** `roles` in the order and with the includes of `skeleton`; permissions by role name. */
    const alignRoles = (skeleton, roles) => {
        const own = new Map((roles || []).map((role) => [role.name, role.permissions]));
        return skeleton.map((role) => ({ name: role.name, include: role.include.slice(), permissions: (own.get(role.name) || []).slice() }));
    };

    /**
     * Skeleton of `current` plus `incoming`: roles it lacks are appended, and a role both have
     * also gets the includes of the incoming one (e.g. "admin" includes "moderator" in PunisherX),
     * unless that would make a cycle. Includes to roles that do not exist are dropped.
     */
    const mergeSkeleton = (current, incoming) => {
        const result = current.map((role) => ({ name: role.name, include: role.include.slice() }));
        const byName = new Map(result.map((role) => [role.name, role]));
        const others = (incoming || []).filter((role) => validName(role.name));
        others.forEach((role) => {
            if (!byName.has(role.name)) {
                const added = { name: role.name, include: [] };
                result.push(added);
                byName.set(role.name, added);
            }
        });
        const reaches = (from, target, seen = new Set()) => from === target || (!seen.has(from) && (seen.add(from), (byName.get(from)?.include || []).some((name) => reaches(name, target, seen))));
        others.forEach((role) => role.include.forEach((name) => {
            const entry = byName.get(role.name);
            if (!byName.has(name) || name === role.name || entry.include.includes(name) || reaches(name, role.name)) return;
            entry.include.push(name);
        }));
        return result;
    };

    /**
     * LuckPerms commands for every plugin of a server at once. `parts` are {catalog, resolver,
     * roles} with aligned roles. One plugin gives exactly its own output; several are merged per
     * group: creategroup once, parents once, then each plugin's nodes. A plugin in mode "roles"
     * (FoundationX) resolves includes itself, so the role nodes a group would inherit through
     * LuckPerms parents are set to false: the player keeps only the role of their own group.
     * Returns { lines, notes }; notes carry the plugin's name.
     */
    function serverCommands(parts, groups, options) {
        const create = !!(options && options.createGroups);
        const single = (part) => part.catalog.mode === 'roles'
            ? { lines: luckPermsCommands(part.roles, groups, { prefix: part.catalog.roleNodePrefix, createGroups: create }), notes: [] }
            : luckPermsGroupCommands(part.catalog, part.resolver, part.roles, groups, { createGroups: create });
        if (parts.length === 0) return { lines: [], notes: [] };
        if (parts.length === 1) {
            const result = single(parts[0]);
            return { lines: result.lines, notes: result.notes.map((note) => ({ ...note, plugin: parts[0].catalog.plugin })) };
        }
        const perGroup = new Map();
        const touch = (group) => {
            if (!perGroup.has(group)) perGroup.set(group, { parents: [], lines: [] });
            return perGroup.get(group);
        };
        parts[0].roles.forEach((role) => {
            const group = validName(role.name) ? groupName(groups, role.name) : '';
            if (group !== '') touch(group);
        });
        const notes = [];
        const seenNotes = new Set();
        const line = /^lp group (\S+) (.+)$/;
        parts.forEach((part) => {
            const result = single(part);
            result.notes.forEach((note) => {
                const key = note.type === 'parent_without_group' ? note.type + ':' + note.role + ':' + note.include : null;
                if (key && seenNotes.has(key)) return;
                if (key) seenNotes.add(key);
                notes.push({ ...note, plugin: part.catalog.plugin });
            });
            result.lines.forEach((text) => {
                const match = line.exec(text);
                if (!match) return;
                const entry = touch(match[1]);
                if (match[2].startsWith('parent add ')) {
                    const parent = match[2].slice('parent add '.length);
                    if (!entry.parents.includes(parent)) entry.parents.push(parent);
                } else if (!entry.lines.includes(text)) entry.lines.push(text);
            });
        });
        // FoundationX role nodes must not travel down LuckPerms parents
        const ancestors = (group, seen = new Set()) => {
            (perGroup.get(group)?.parents || []).forEach((parent) => {
                if (seen.has(parent)) return;
                seen.add(parent);
                ancestors(parent, seen);
            });
            return seen;
        };
        parts.filter((part) => part.catalog.mode === 'roles').forEach((part) => {
            const roleNodes = new Map(); // group -> role nodes it sets
            part.roles.forEach((role) => {
                const group = validName(role.name) ? groupName(groups, role.name) : '';
                if (group === '') return;
                if (!roleNodes.has(group)) roleNodes.set(group, []);
                roleNodes.get(group).push(part.catalog.roleNodePrefix + role.name);
            });
            perGroup.forEach((entry, group) => {
                const own = new Set(roleNodes.get(group) || []);
                ancestors(group).forEach((ancestor) => (roleNodes.get(ancestor) || []).forEach((node) => {
                    const text = 'lp group ' + group + ' permission set ' + node + ' false';
                    if (!own.has(node) && !entry.lines.includes(text)) entry.lines.push(text);
                }));
            });
        });
        // the same node in two catalogs: whichever plugin's output comes last wins in LuckPerms
        const owners = new Map();
        parts.forEach((part) => part.catalog.permissions.forEach((permission) => {
            if (!owners.has(permission.node)) owners.set(permission.node, new Set());
            owners.get(permission.node).add(part.catalog.plugin);
        }));
        const shared = [...owners].filter(([, plugins]) => plugins.size > 1);
        if (shared.length) notes.push({ type: 'overlap', count: shared.length, node: shared[0][0], plugins: [...shared[0][1]].join(', ') });

        const lines = [];
        if (create) perGroup.forEach((_, group) => lines.push('lp creategroup ' + group));
        perGroup.forEach((entry, group) => {
            entry.parents.forEach((parent) => lines.push('lp group ' + group + ' parent add ' + parent));
            lines.push(...entry.lines);
        });
        return { lines, notes };
    }

    /** Roles from the catalog's templates (player, helper, moderator, admin). */
    const fromTemplates = (catalog) => catalog.templates.filter((template) => validName(template.name))
        .map((template) => ({ name: template.name, include: template.include.slice(), permissions: template.permissions.slice() }));

    return {
        SUPPORTED_SCHEMA,
        SUPPORTED_SCHEMAS,
        validName,
        validGroup,
        normalizeCatalog,
        createResolver,
        createEditor,
        cellState,
        renderRolesYml,
        parseRolesYml,
        luckPermsCommands,
        luckPermsGroupCommands,
        upgradeRoles,
        pruneUnknown,
        catalogSnapshot,
        fromTemplates,
        alignRoles,
        mergeSkeleton,
        serverCommands,
    };
});
