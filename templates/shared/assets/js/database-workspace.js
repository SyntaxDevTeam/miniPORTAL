/* Manager SQL: drzewo tabel, formularze, siatka danych, eksport i import (DatabaseWorkspaceThemeInterface). */
(() => {
  const root = document.querySelector("[data-dbm]");
  if (!root) return;

  const { base, csrf, db, table, manage, sprite } = root.dataset;
  const $ = (selector, scope = root) => scope.querySelector(selector);
  const $$ = (selector, scope = root) => [...scope.querySelectorAll(selector)];
  const FLASH = "miniportal.dbm.flash";
  // Te formularze nie przeładowują strony, więc wskaźnik z page-loading.js zablokowałby ich ponowne wysłanie.
  $$('form:not([method="get"])').forEach((form) => { form.dataset.noLoading = ""; });

  const element = (tag, properties = {}, ...children) => {
    const node = document.createElement(tag);
    for (const [name, value] of Object.entries(properties)) {
      if (name === "class") node.className = value;
      else if (name in node && typeof value !== "string") node[name] = value;
      else node.setAttribute(name, value);
    }
    node.append(...children);
    return node;
  };
  const icon = (name) => {
    const svg = document.createElementNS("http://www.w3.org/2000/svg", "svg");
    svg.setAttribute("class", "dbm-icon");
    svg.setAttribute("aria-hidden", "true");
    const use = document.createElementNS("http://www.w3.org/2000/svg", "use");
    use.setAttribute("href", `${sprite}#${name}`);
    svg.append(use);
    return svg;
  };
  const link = (view, database = db, target = table, extra = {}) => {
    const query = new URLSearchParams({ view });
    if (database) query.set("db", database);
    if (target) query.set("table", target);
    Object.entries(extra).forEach(([key, value]) => query.set(key, value));
    return `${base}?${query}`;
  };
  const storage = {
    get(area, key) { try { return area.getItem(key); } catch { return null; } },
    set(area, key, value) { try { area.setItem(key, value); } catch { /* prywatny tryb przeglądarki */ } },
  };

  // --- Komunikaty ---
  const messages = $("[data-dbm-messages]");
  const notice = (tone, text, sql = [], results = []) => {
    const symbol = { success: "info", error: "warning" }[tone] ?? "info";
    const box = element("div", { class: `dbm-notice is-${tone}`, role: tone === "error" ? "alert" : "status" }, icon(symbol));
    const body = element("div");
    body.append(element("p", {}, text));
    if (sql.length > 0) body.append(element("pre", { class: "dbm-code" }, sql.join(";\n")));
    results.filter((result) => result.type === "rows").forEach((result) => {
      const list = element("ul", { class: "dbm-plain" });
      result.rows.forEach((row) => list.append(element("li", {}, row.filter((cell) => typeof cell === "string").join(" · "))));
      body.append(list);
    });
    const close = element("button", { type: "button", class: "dbm-tool", "aria-label": "Zamknij komunikat" }, icon("close"));
    close.addEventListener("click", () => box.remove());
    box.append(body, close);
    messages.replaceChildren(box);
    if (tone === "error") box.scrollIntoView({ block: "nearest" });
  };
  const flash = storage.get(sessionStorage, FLASH);
  if (flash) {
    try {
      sessionStorage.removeItem(FLASH);
      const { message, sql, results } = JSON.parse(flash);
      notice("success", message, sql, results);
    } catch { /* uszkodzony wpis */ }
  }

  // --- Komunikacja z serwerem ---
  const parse = async (response) => {
    // Zapytanie przekierowane do potwierdzenia tożsamości nie dotarło do bazy.
    if (response.redirected && response.url.includes("/admin/confirm-identity")) {
      return { ok: false, error: "Potwierdzenie tożsamości wygasło. Zapytanie nie zostało wykonane. Skopiuj niezapisaną treść i odśwież stronę, aby potwierdzić ją ponownie." };
    }
    try {
      return await response.json();
    } catch {
      return { ok: false, error: response.status === 403
        ? "Podgląd roli jest tylko do odczytu albo sesja wygasła."
        : response.status === 413 ? "Plik lub zapytanie przekracza limit serwera."
        : `Serwer nie zwrócił wyniku (HTTP ${response.status}). Operacja mogła się wykonać, więc sprawdź stan bazy.` };
    }
  };
  const send = async (url, options) => {
    root.classList.add("is-busy");
    try {
      return await parse(await fetch(url, { credentials: "same-origin", ...options }));
    } catch {
      return { ok: false, error: "Brak połączenia z serwerem." };
    } finally {
      root.classList.remove("is-busy");
    }
  };
  const read = (action, parameters = {}) => send(`${base}/api?${new URLSearchParams({ action, db, table, ...parameters })}`, {});
  const post = (body) => send(`${base}/api`, {
    method: "POST",
    headers: { "Content-Type": "application/json", "X-CSRF-Token": csrf },
    body: JSON.stringify({ db, table, ...body }),
  });

  // --- Okna ---
  const dialog = $("[data-dbm-dialog]");
  const ask = ({ title, lines = [], sql = [], confirm = "", danger = false }) => new Promise((resolve) => {
    $("h2", dialog).textContent = title;
    $("[data-dbm-dialog-body]", dialog).replaceChildren(...lines.map((line) => element("p", {}, line)));
    const code = $("[data-dbm-dialog-sql]", dialog);
    code.hidden = sql.length === 0;
    code.textContent = sql.map((statement) => `${statement};`).join("\n");
    const ok = $("[data-dbm-dialog-ok]", dialog);
    ok.textContent = confirm;
    ok.hidden = confirm === "";
    ok.classList.toggle("is-danger", danger);
    dialog.returnValue = "";
    const closed = () => {
      // Spóźnione zdarzenie po poprzednim oknie nie dotyczy tego, które jest teraz otwarte.
      if (dialog.open) return;
      dialog.removeEventListener("close", closed);
      resolve(dialog.returnValue === "ok");
    };
    dialog.addEventListener("close", closed);
    dialog.showModal();
    if (danger) $('[value="cancel"]', dialog).focus();
  });

  /** Wykonuje zapis; gdy serwer uzna go za groźny, pyta i powtarza z potwierdzeniem. */
  const confirmed = async (request) => {
    let answer = await request(false);
    if (answer.confirm) {
      const agreed = await ask({
        title: "Potwierdź operację", lines: answer.confirm, sql: answer.sql ?? [], confirm: "Wykonaj", danger: true,
      });
      if (!agreed) return null;
      answer = await request(true);
    }
    return answer;
  };
  const run = async (body, { reload = true } = {}) => {
    const answer = await confirmed((confirm) => post({ ...body, confirm }));
    if (answer === null) return null;
    if (!answer.ok) {
      notice("error", answer.error ?? "Operacja nie powiodła się.", answer.sql ?? []);
      return answer;
    }
    if (reload) {
      storage.set(sessionStorage, FLASH, JSON.stringify({
        message: answer.message, sql: (answer.sql ?? []).slice(0, 20), results: answer.results ?? [],
      }));
      if (answer.redirect) window.location.href = answer.redirect;
      else window.location.reload();
    }
    return answer;
  };
  const preview = async (body) => {
    const answer = await post({ ...body, preview: true });
    if (answer.ok) await ask({ title: "Podgląd SQL", sql: answer.sql });
    else notice("error", answer.error);
  };

  /** Zamienia pola a[0][b] na zagnieżdżony obiekt, bez przycinania wartości. */
  const values = (form) => {
    const result = {};
    for (const [name, value] of new FormData(form)) {
      const path = name.split("[").map((part) => part.replace("]", ""));
      let target = result;
      path.forEach((part, index) => {
        const last = index === path.length - 1;
        if (last && part === "") target[Object.keys(target).length] = value;
        else if (last) target[part] = value;
        else target = target[part] ??= {};
      });
    }
    return result;
  };

  const api = { root, $, $$, element, icon, link, read, post, run, ask, notice, confirmed, storage, db, table };
  window.miniportalDatabase = api;

  // Aktywna karta ma być widoczna także na wąskim ekranie.
  const activeTab = $(".dbm-tabs [aria-current]");
  if (activeTab) activeTab.parentElement.scrollLeft = activeTab.offsetLeft - 40;

  // --- Drzewo ---
  const tree = $("[data-dbm-tree]");
  if (tree) {
    const toggle = $("[data-dbm-tree-toggle]");
    const narrow = window.matchMedia("(max-width: 991.98px)");
    const setTree = (open, remember = false) => {
      root.classList.toggle("is-tree-closed", !open);
      toggle?.setAttribute("aria-expanded", String(open));
      if (remember && !narrow.matches) storage.set(localStorage, "miniportal.dbm.tree", open ? "1" : "0");
    };
    setTree(!narrow.matches && storage.get(localStorage, "miniportal.dbm.tree") !== "0");
    toggle?.addEventListener("click", () => setTree(root.classList.contains("is-tree-closed"), true));

    const item = (database, { name, view }) => element("li", { "data-dbm-tree-table": name },
      element("button", { type: "button", class: "dbm-tree-toggle", "aria-expanded": "false", "aria-label": `Kolumny ${name}` }, icon("chevron")),
      element("a", { class: "dbm-tree-structure", href: link("structure", database, name), title: "Struktura", "aria-label": `Struktura ${name}` }, icon(view ? "eye" : "table")),
      element("a", { href: link("browse", database, name), title: name }, name));
    const load = async (details, force = false) => {
      if (!force && "loaded" in details.dataset) return;
      details.dataset.loaded = "";
      const answer = await read("tables", { db: details.dataset.dbmTreeDb });
      if (!answer.ok) {
        delete details.dataset.loaded;
        notice("error", answer.error);
        return;
      }
      $("ul", details).replaceChildren(...answer.tables.map((entry) => item(details.dataset.dbmTreeDb, entry)));
      filter();
    };
    api.reloadTree = () => $$("[data-dbm-tree-db][open]", tree).forEach((details) => load(details, true));
    $$("[data-dbm-tree-db]", tree).forEach((details) => details.addEventListener("toggle", () => { if (details.open) load(details); }));

    tree.addEventListener("click", async (event) => {
      const button = event.target.closest(".dbm-tree-toggle");
      if (!button) return;
      const row = button.closest("li");
      const open = button.getAttribute("aria-expanded") !== "true";
      button.setAttribute("aria-expanded", String(open));
      const existing = $(".dbm-tree-columns", row);
      if (existing) { existing.hidden = !open; return; }
      const answer = await read("columns", { db: row.closest("details").dataset.dbmTreeDb, table: row.dataset.dbmTreeTable });
      if (!answer.ok) { notice("error", answer.error); return; }
      const list = element("ul", { class: "dbm-tree-columns" });
      answer.columns.forEach((column) => list.append(element("li", { title: column.type }, icon(column.key === "PRI" ? "key" : "column"), column.name)));
      row.append(list);
    });

    const input = $("[data-dbm-tree-filter]", tree);
    const filter = () => {
      const term = input.value.trim().toLocaleLowerCase("pl");
      let found = 0;
      $$("[data-dbm-tree-table]", tree).forEach((row) => {
        row.hidden = term !== "" && !row.dataset.dbmTreeTable.toLocaleLowerCase("pl").includes(term);
        if (!row.hidden) found++;
      });
      $("[data-dbm-tree-empty]", tree).hidden = term === "" || found > 0;
    };
    input.addEventListener("input", filter);
    const current = $(".is-current", tree);
    if (current) {
      const box = $(".dbm-tree-scroll", tree);
      box.scrollTop = Math.max(0, current.offsetTop - box.clientHeight / 2);
    }
  }
  document.addEventListener("keydown", (event) => {
    if (event.key === "Escape" && !dialog.open && window.matchMedia("(max-width: 991.98px)").matches) root.classList.add("is-tree-closed");
  });

  // --- Formularze i pojedyncze operacje ---
  root.addEventListener("click", (event) => {
    const button = event.target.closest("[data-dbm-action]");
    if (button) run(JSON.parse(button.dataset.dbmAction));
  });
  $$("[data-dbm-form]").forEach((form) => {
    const body = () => {
      const data = values(form);
      // Puste wiersze nowych kolumn pomijamy, ale kolejność pozostałych zostaje.
      if (["table.create", "columns.add"].includes(form.dataset.dbmForm)) {
        data.columns = Object.values(data.columns ?? {}).filter((column) => (column.name ?? "").trim() !== "");
      }
      return { ...data, action: form.dataset.dbmForm };
    };
    form.addEventListener("submit", (event) => { event.preventDefault(); run(body()); });
    $("[data-dbm-preview]", form)?.addEventListener("click", () => { if (form.reportValidity()) preview(body()); });
  });

  $$("[data-dbm-repeat]").forEach((list) => {
    const button = $("[data-dbm-repeat-add]", list.closest("form"));
    button?.addEventListener("click", () => {
      const copy = list.lastElementChild.cloneNode(true);
      const index = list.children.length;
      $$("[name]", copy).forEach((field) => {
        field.name = field.name.replace(/\[\d+\]/, `[${index}]`);
        if (field.type === "checkbox") field.checked = false;
        else if (field.tagName === "SELECT") field.selectedIndex = Math.max(0, [...field.options].findIndex((option) => option.defaultSelected));
        else field.value = "";
        field.required = false;
      });
      list.append(copy);
      if ("dbmColumn" in copy.dataset) column(copy);
      $("input, select", copy)?.focus();
    });
  });

  const column = (box) => {
    const refresh = () => {
      const type = $("[data-dbm-type]", box).value;
      const list = ["enum", "set"].includes(type);
      $("[data-dbm-length-label]", box).textContent = list ? "Wartości" : "Długość";
      $("[data-dbm-length]", box).placeholder = list ? "'nowe','gotowe'" : { varchar: "np. 255", decimal: "np. 10,2" }[type] ?? "";
      $("[data-dbm-default-value]", box).hidden = !["value", "expression"].includes($("[data-dbm-default]", box).value);
    };
    $("[data-dbm-type]", box).addEventListener("change", refresh);
    $("[data-dbm-default]", box).addEventListener("change", refresh);
    refresh();
  };
  $$("[data-dbm-column]").forEach(column);

  $$("[data-dbm-edit-index]").forEach((button) => button.addEventListener("click", () => {
    const index = JSON.parse(button.dataset.dbmEditIndex);
    const details = $("[data-dbm-index-form]");
    const form = $("form", details);
    details.open = true;
    const parts = $("[data-dbm-repeat]", form);
    while (parts.children.length > 1) parts.lastElementChild.remove();
    while (parts.children.length < index.columns.length) $("[data-dbm-repeat-add]", form).click();
    form.elements.replaces.value = index.name;
    form.elements.kind.value = index.kind;
    form.elements.name.value = index.kind === "primary" ? "" : index.name;
    index.columns.forEach((part, position) => {
      form.elements[`columns[${position}][name]`].value = part.name;
      form.elements[`columns[${position}][length]`].value = part.length ?? "";
    });
    form.scrollIntoView({ block: "center" });
    form.elements.kind.focus();
  }));

  const target = $("[data-dbm-ref-table]");
  target?.addEventListener("change", async () => {
    const answer = target.value === "" ? { ok: true, columns: [] } : await read("columns", { table: target.value });
    if (!answer.ok) { notice("error", answer.error); return; }
    $$("[data-dbm-ref-columns]").forEach((select) => {
      select.replaceChildren(...answer.columns.map((entry) => element("option", { value: entry.name }, `${entry.name} (${entry.type})`)));
      select.value = answer.columns.find((entry) => entry.key === "PRI")?.name ?? "";
    });
  });

  // --- Zaznaczanie i operacje zbiorcze ---
  const submit = (url, fields) => {
    const form = element("form", { method: "post", action: url, hidden: true });
    Object.entries({ _token: csrf, ...fields }).forEach(([name, value]) => form.append(element("input", { type: "hidden", name, value })));
    document.body.append(form);
    form.submit();
    form.remove();
  };
  const exportFile = (options) => submit(`${base}/export`, { options: JSON.stringify({ db, ...options }) });
  api.exportFile = exportFile;

  $$("[data-dbm-bulk]").forEach((form) => {
    const boxes = $$("[data-dbm-check]", form);
    const all = $("[data-dbm-check-all]", form);
    const chosen = () => boxes.filter((box) => box.checked && !box.closest("tr").hidden);
    const names = () => chosen().map((box) => box.value);
    const keys = () => chosen().map((box) => JSON.parse(box.closest("tr").dataset.key));
    let last = null;
    const refresh = () => {
      const count = chosen().length;
      const label = $("[data-dbm-selected]", form);
      if (label) label.textContent = `Zaznaczone: ${count}`;
      $$("[data-dbm-selection] button", form).forEach((button) => {
        if (!("dbmExportQuery" in button.dataset)) button.disabled = count === 0;
      });
      boxes.forEach((box) => box.closest("tr").classList.toggle("is-selected", box.checked));
      if (all) {
        all.checked = count > 0 && count === boxes.filter((box) => !box.closest("tr").hidden).length;
        all.indeterminate = count > 0 && !all.checked;
      }
    };
    form.addEventListener("submit", (event) => event.preventDefault());
    all?.addEventListener("change", () => {
      boxes.forEach((box) => { if (!box.closest("tr").hidden) box.checked = all.checked; });
      refresh();
    });
    boxes.forEach((box, index) => box.addEventListener("click", (event) => {
      if (event.shiftKey && last !== null) {
        boxes.slice(Math.min(last, index), Math.max(last, index) + 1).forEach((other) => { if (!other.closest("tr").hidden) other.checked = box.checked; });
      }
      last = index;
      refresh();
    }));
    refresh();

    const search = $("[data-dbm-filter-rows]", form) ?? (form.dataset.dbmBulk === "rows" ? $("[data-dbm-filter-rows]") : null);
    search?.addEventListener("input", () => {
      const term = search.value.toLocaleLowerCase("pl");
      $$("tbody tr", form).forEach((row) => { row.hidden = term !== "" && !row.textContent.toLocaleLowerCase("pl").includes(term); });
      refresh();
    });
    search?.addEventListener("keydown", (event) => { if (event.key === "Enter") event.preventDefault(); });

    $("[data-dbm-run-tables]", form)?.addEventListener("click", () => run({
      action: "tables.run", tables: names(), operation: $("[data-dbm-operation]", form).value, ignore_foreign_keys: $("[data-dbm-ignore-keys]", form).checked,
    }));
    $("[data-dbm-export-selected]", form)?.addEventListener("click", () => { window.location.href = link("export", db, "", { tables: JSON.stringify(names()) }); });
    $("[data-dbm-drop-columns]", form)?.addEventListener("click", () => run({ action: "columns.drop", columns: names() }));
    $$("[data-dbm-index-selected]", form).forEach((button) => button.addEventListener("click", () => run({
      action: "index.save", kind: button.dataset.dbmIndexSelected, name: "", columns: names().map((name) => ({ name })),
    })));
    $$("[data-dbm-rows]", form).forEach((button) => button.addEventListener("click", async () => {
      const mode = button.dataset.dbmRows;
      if (mode === "delete") await deleteRows(keys());
      else if (mode === "export") {
        const format = await askFormat();
        if (format) exportFile({ tables: [table], keys: keys(), format, content: "data", header: true, delimiter: ";", safe: format === "csv" });
      } else submit(link("rows"), { keys: JSON.stringify(keys()), mode });
    }));
  });
  const askFormat = async () => {
    const select = element("select", { "aria-label": "Format" }, ...["sql", "csv", "json"].map((format) => element("option", { value: format }, format.toUpperCase())));
    const answer = ask({ title: "Eksport zaznaczonych wierszy", confirm: "Pobierz" });
    $("[data-dbm-dialog-body]", dialog).replaceChildren(element("label", {}, "Format ", select));
    return await answer ? select.value : null;
  };
  const deleteRows = async (keys) => {
    const agreed = await ask({
      title: keys.length === 1 ? "Usunąć wiersz?" : `Usunąć wiersze: ${keys.length}?`, lines: ["Tej operacji nie da się cofnąć."], confirm: "Usuń", danger: true,
    });
    if (agreed) await run({ action: "rows.delete", keys });
  };
  root.addEventListener("click", (event) => {
    const remove = event.target.closest("[data-dbm-delete-row]");
    if (remove) deleteRows([JSON.parse(remove.closest("tr").dataset.key)]);
    const query = event.target.closest("[data-dbm-export-query]");
    if (query) exportFile({ sql: query.dataset.sql, format: query.dataset.dbmExportQuery, header: true, delimiter: ";", safe: true });
  });

  // --- Stronicowanie ---
  $$("[data-dbm-jump]").forEach((select) => select.addEventListener("change", () => { window.location.href = select.value; }));
  $$("[data-dbm-go]").forEach((input) => input.addEventListener("change", () => {
    const page = Math.max(1, Number.parseInt(input.value, 10) || 1);
    window.location.href = `${input.dataset.dbmGo}&page=${page}`;
  }));

  // --- Edycja w komórce ---
  const grid = $("[data-dbm-grid]");
  const columnData = $("[data-dbm-columns]");
  if (grid && columnData) {
    const columns = JSON.parse(columnData.textContent);
    const offset = grid.dataset.editable ? 2 : 0;
    const meta = (cell) => columns[cell.cellIndex - offset];
    const render = (cell, value) => {
      cell.classList.remove("is-null", "is-long");
      delete cell.dataset.size;
      if (value === null) { cell.classList.add("is-null"); cell.textContent = "NULL"; }
      else if (typeof value === "object") {
        cell.classList.add("is-long");
        cell.dataset.size = value.size;
        cell.textContent = "hex" in value ? (value.size > 32 ? `[dane binarne, ${value.size} B]` : `0x${value.hex}`) : `${value.text}…`;
      } else cell.textContent = value;
    };
    const full = async (cell) => {
      if (cell.classList.contains("is-null")) return { ok: true, value: null, binary: meta(cell).binary };
      if (!("size" in cell.dataset)) return { ok: true, value: cell.textContent, binary: false };
      return read("cell", { column: meta(cell).name, key: cell.closest("tr").dataset.key });
    };
    const edit = async (cell) => {
      const info = meta(cell);
      if (!info || info.readonly || $(".dbm-cell-editor", cell)) return;
      const answer = await full(cell);
      if (!answer.ok) { notice("error", answer.error); return; }
      const original = [...cell.childNodes];
      const old = answer.value;
      const binary = answer.binary || info.binary;
      const start = old === null ? "" : old;
      let field;
      if (info.choices.length > 0) {
        field = element("select", { multiple: info.multiple });
        if (!info.multiple) field.append(element("option", { value: "" }, ""));
        info.choices.forEach((choice) => field.append(element("option", { value: choice, selected: info.multiple ? start.split(",").includes(choice) : choice === start }, choice)));
      } else {
        const long = info.long || start.length > 60 || start.includes("\n");
        field = element("textarea", { rows: long ? "6" : "1", spellcheck: "false" });
        field.value = start;
        if (binary) field.placeholder = "zapis szesnastkowy";
      }
      field.setAttribute("aria-label", `Wartość kolumny ${info.name}`);
      const isNull = element("input", { type: "checkbox", checked: old === null });
      const save = element("button", { type: "button", class: "dbm-button is-primary" }, "Zapisz");
      const cancel = element("button", { type: "button", class: "dbm-button" }, "Anuluj");
      const editor = element("div", { class: "dbm-cell-editor" }, field, element("div", { class: "dbm-actions" }, save, cancel,
        ...(info.nullable ? [element("label", { class: "dbm-check" }, isNull, "NULL")] : [])));
      const close = () => { cell.classList.remove("is-editing"); cell.replaceChildren(...original); };
      field.addEventListener("input", () => { isNull.checked = false; });
      const commit = async () => {
        const text = info.multiple ? [...field.selectedOptions].map((option) => option.value).join(",") : field.value;
        if (isNull.checked ? old === null : old !== null && text === start) { close(); return; }
        save.disabled = true;
        const row = cell.closest("tr");
        const value = isNull.checked ? null : binary ? { hex: text } : text;
        const result = await run({ action: "cell.save", key: JSON.parse(row.dataset.key), column: info.name, value }, { reload: false });
        save.disabled = false;
        if (!result?.ok) { field.focus(); return; }
        close();
        if (!result.row) { window.location.reload(); return; }
        row.dataset.key = JSON.stringify(result.row.key);
        $$("[data-dbm-row-link]", row).forEach((anchor) => {
          anchor.href = link("rows", db, table, { keys: JSON.stringify([result.row.key]), ...(anchor.dataset.dbmRowLink === "copy" ? { mode: "copy" } : {}) });
        });
        columns.forEach((entry, index) => {
          const other = row.cells[index + offset];
          if (!other.querySelector("a") || other === cell) render(other, result.row.cells[entry.name]);
        });
        cell.classList.add("is-saved");
        notice("success", result.message, result.sql);
        cell.focus();
      };
      save.addEventListener("click", commit);
      cancel.addEventListener("click", () => { close(); cell.focus(); });
      editor.addEventListener("keydown", (event) => {
        event.stopPropagation();
        if (event.key === "Escape") { close(); cell.focus(); }
        if (event.key === "Enter" && !event.shiftKey && event.target === field) { event.preventDefault(); commit(); }
      });
      cell.classList.add("is-editing");
      cell.classList.remove("is-saved");
      cell.replaceChildren(editor);
      field.focus();
      field.select?.();
    };
    const show = async (cell) => {
      const answer = await full(cell);
      if (!answer.ok) { notice("error", answer.error); return; }
      const text = answer.value === null ? "NULL" : answer.binary ? `0x${answer.value}` : answer.value;
      const done = ask({ title: meta(cell).name });
      $("[data-dbm-dialog-body]", dialog).replaceChildren(element("pre", { class: "dbm-code" }, text));
      await done;
    };
    const cells = $$("tbody td", grid).filter((cell) => !cell.classList.contains("is-check") && !cell.classList.contains("is-actions"));
    cells.forEach((cell) => { cell.tabIndex = -1; });
    if (cells[0]) cells[0].tabIndex = 0;
    grid.addEventListener("dblclick", (event) => {
      const cell = event.target.closest("tbody td");
      if (!cell || !meta(cell)) return;
      if (grid.dataset.editable) edit(cell);
      else if (cell.classList.contains("is-long") && manage) show(cell);
    });
    grid.addEventListener("keydown", (event) => {
      const cell = event.target;
      if (cell.tagName !== "TD") return;
      const move = { ArrowRight: [0, 1], ArrowLeft: [0, -1], ArrowDown: [1, 0], ArrowUp: [-1, 0] }[event.key];
      if (move) {
        const next = cell.parentElement.parentElement.rows[cell.parentElement.sectionRowIndex + move[0]]?.cells[cell.cellIndex + move[1]];
        if (next && meta(next)) { event.preventDefault(); cell.tabIndex = -1; next.tabIndex = 0; next.focus(); }
      } else if ((event.key === "Enter" || event.key === "F2") && grid.dataset.editable) { event.preventDefault(); edit(cell); }
    });
  }

  // --- Formularz wierszy ---
  const rowsForm = $("[data-dbm-rows-form]");
  if (rowsForm) {
    const mode = rowsForm.dataset.dbmRowsForm;
    const fields = $$("[data-dbm-field]", rowsForm).map((box) => {
      const input = $("[data-dbm-value]", box);
      const text = () => (input.multiple ? [...input.selectedOptions].map((option) => option.value).join(",") : input.value);
      const field = { box, input, text, start: text(), startNull: $("[data-dbm-null]", box)?.checked ?? false, touched: false };
      const touch = () => { field.touched = true; };
      input.addEventListener("input", () => {
        touch();
        const empty = $("[data-dbm-null]", box);
        if (empty) empty.checked = false;
      });
      $("[data-dbm-null]", box)?.addEventListener("change", touch);
      $("[data-dbm-function]", box).addEventListener("change", touch);
      return field;
    });
    /** Wartość do zapisania albo undefined, gdy pole ma zostać pominięte. */
    const fieldValue = ({ box, text, start, startNull, touched }) => {
      if ("readonly" in box.dataset) return undefined;
      const choice = $("[data-dbm-function]", box).value;
      if (choice !== "") return { function: choice, value: text() };
      const isNull = $("[data-dbm-null]", box)?.checked ?? false;
      const changed = isNull !== startNull || (!isNull && text() !== start);
      if (mode === "edit" && !changed) return undefined;
      if (mode === "copy" && "skipped" in box.dataset && !changed) return undefined;
      if (mode === "insert" && !touched) return box.dataset.text ? "" : undefined;
      if (isNull) return null;
      return "binary" in box.dataset ? { hex: text() } : text();
    };
    const body = () => ({
      action: mode === "edit" ? "rows.update" : "rows.insert",
      then: rowsForm.elements.then?.value ?? "",
      rows: $$("[data-dbm-row]", rowsForm).map((row) => {
        const data = {};
        fields.filter((field) => row.contains(field.box)).forEach((field) => {
          const value = fieldValue(field);
          if (value !== undefined) data[field.box.dataset.dbmField] = value;
        });
        return { ...(row.dataset.key ? { key: JSON.parse(row.dataset.key) } : {}), values: data };
      }),
    });
    rowsForm.addEventListener("submit", (event) => { event.preventDefault(); run(body()); });
    $("[data-dbm-preview]", rowsForm).addEventListener("click", () => preview(body()));
  }

  // --- Wybór tabel ---
  $$("[data-dbm-picker]").forEach((picker) => {
    const all = $("[data-dbm-pick-all]", picker);
    const boxes = $$(":scope > div input", picker);
    const refresh = () => {
      const count = boxes.filter((box) => box.checked).length;
      all.checked = count === boxes.length;
      all.indeterminate = count > 0 && count < boxes.length;
      boxes[0]?.setCustomValidity(count === 0 ? "Wybierz co najmniej jedną tabelę." : "");
    };
    all.addEventListener("change", () => { boxes.forEach((box) => { box.checked = all.checked; }); refresh(); });
    picker.addEventListener("change", refresh);
    refresh();
  });
  const picked = (form) => {
    const boxes = $$("[data-dbm-picker] > div input", form);
    return { chosen: boxes.filter((box) => box.checked).map((box) => box.value), total: boxes.length };
  };

  // --- Wyszukiwanie ---
  const search = $("[data-dbm-search]");
  search?.addEventListener("submit", (event) => {
    event.preventDefault();
    const filters = [];
    const anywhere = $('[data-column="*"]', search).value;
    if (anywhere !== "") filters.push(["*", "contains", anywhere]);
    $$("[data-dbm-condition]", search).forEach((row) => {
      const operator = $("select", row).value;
      const value = $("input", row).value;
      if (value !== "" || ["null", "not_null", "empty"].includes(operator)) filters.push([row.dataset.dbmCondition, operator, value]);
    });
    const extra = {};
    if (filters.length > 0) extra.filters = JSON.stringify(filters);
    if (search.elements.match.value) extra.match = search.elements.match.value;
    if (search.elements.sort.value) Object.assign(extra, { sort: search.elements.sort.value, dir: search.elements.dir.value });
    window.location.href = link("browse", db, table, extra);
  });
  const searchDatabase = $("[data-dbm-search-database]");
  searchDatabase?.addEventListener("submit", (event) => {
    event.preventDefault();
    const { chosen, total } = picked(searchDatabase);
    window.location.href = link("search", db, "", { q: searchDatabase.elements.q.value, ...(chosen.length < total ? { tables: JSON.stringify(chosen) } : {}) });
  });

  // --- Eksport i import ---
  $$("[data-dbm-export], [data-dbm-import]").forEach((form) => {
    const refresh = () => $$("[data-dbm-for]", form).forEach((box) => { box.hidden = !box.dataset.dbmFor.split(" ").includes(form.elements.format.value); });
    form.elements.format.addEventListener("change", refresh);
    refresh();
  });
  const exporter = $("[data-dbm-export]");
  exporter?.addEventListener("submit", (event) => {
    event.preventDefault();
    const options = {};
    [...exporter.elements].forEach((field) => {
      if (!field.name) return;
      if (field.type === "checkbox") options[field.name] = field.checked;
      else options[field.name] = field.value;
    });
    exportFile({ ...options, tables: table ? [table] : picked(exporter).chosen });
  });
  const importer = $("[data-dbm-import]");
  if (importer) {
    const file = importer.elements.file;
    const drop = $(".dbm-drop", importer);
    file.addEventListener("change", () => {
      const name = file.files[0]?.name ?? "";
      $("[data-dbm-file-name]", importer).textContent = name || "Wybierz plik lub upuść go tutaj";
      const format = name.replace(/\.(gz|zip)$/i, "").split(".").pop().toLowerCase();
      if ([...importer.elements.format.options].some((option) => option.value === format)) {
        importer.elements.format.value = format;
        importer.elements.format.dispatchEvent(new Event("change"));
      }
    });
    ["dragover", "dragleave", "drop"].forEach((type) => drop.addEventListener(type, (event) => {
      event.preventDefault();
      drop.classList.toggle("is-over", type === "dragover");
      if (type === "drop" && event.dataTransfer.files.length > 0) {
        file.files = event.dataTransfer.files;
        file.dispatchEvent(new Event("change"));
      }
    }));
    importer.addEventListener("submit", async (event) => {
      event.preventDefault();
      const limit = Number(importer.dataset.limit);
      if (limit > 0 && file.files[0].size > limit) { notice("error", "Plik jest większy niż limit serwera. Skompresuj go do .gz albo podziel."); return; }
      const button = $('[type="submit"]', importer);
      button.disabled = true;
      const answer = await confirmed((confirm) => {
        const data = new FormData(importer);
        data.set("db", db);
        data.set("table", table);
        if (confirm) data.set("confirm", "1");
        return send(`${base}/import`, { method: "POST", headers: { "X-CSRF-Token": csrf }, body: data });
      });
      button.disabled = false;
      if (answer === null) return;
      notice(answer.ok ? "success" : "error", [answer.message, answer.error].filter(Boolean).join("\n\n"));
      api.reloadTree?.();
    });
  }
})();
