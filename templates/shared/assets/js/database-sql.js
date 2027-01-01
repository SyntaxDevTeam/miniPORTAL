/* Manager SQL: edytor z podpowiedziami, wyniki zapytań i konsola na dole ekranu. */
(() => {
  const api = window.miniportalDatabase;
  if (!api) return;
  const { root, $, $$, element, icon, link, read, post, confirmed, notice, exportFile, storage, db, table } = api;
  const queries = JSON.parse($("[data-dbm-queries]")?.textContent ?? '{"saved":[],"recent":[]}');
  const OPEN = "miniportal.dbm.console";
  const DRAFT = "miniportal.dbm.draft";

  let hints = null;
  const loadHints = async () => {
    if (hints !== null || db === "") return;
    hints = {};
    const answer = await read("hints", { table: "" });
    if (answer.ok) hints = answer.tables;
  };

  const editor = (textarea, onRun) => {
    if (!window.CodeMirror) return { get: () => textarea.value, set: (value) => { textarea.value = value; }, insert: (text) => textarea.setRangeText(text), focus: () => textarea.focus(), selection: () => "" };
    const code = window.CodeMirror.fromTextArea(textarea, {
      mode: "text/x-mariadb", lineNumbers: true, lineWrapping: true, indentWithTabs: false, smartIndent: true, inputStyle: "contenteditable",
      extraKeys: {
        "Ctrl-Enter": onRun, "Cmd-Enter": onRun, "Ctrl-Space": "autocomplete", "Ctrl-L": (cm) => cm.setValue(""),
        Tab: (cm) => (cm.somethingSelected() ? cm.indentSelection("add") : cm.replaceSelection("  ")),
        Esc: (cm) => cm.getInputField().blur(),
      },
      hintOptions: { completeSingle: false, get tables() { return hints ?? {}; }, defaultTable: table || undefined },
    });
    code.getInputField().setAttribute("aria-label", "Zapytanie SQL");
    code.on("focus", loadHints);
    code.on("inputRead", (cm, change) => {
      if (/^[\w.`]$/.test(change.text[0] ?? "") && !cm.state.completionActive && cm.getTokenAt(cm.getCursor()).type !== "string") cm.showHint();
    });
    return {
      get: () => code.getValue(), set: (value) => { code.setValue(value); code.setCursor(code.lineCount(), 0); }, insert: (text) => code.replaceSelection(text),
      focus: () => code.focus(), selection: () => code.getSelection(), refresh: () => code.refresh(),
    };
  };

  // --- Wyniki ---
  const cell = (value) => {
    if (value === null) return element("td", { class: "is-null" }, "NULL");
    if (typeof value === "object") {
      return element("td", { class: "is-long" }, "hex" in value ? (value.size > 32 ? `[dane binarne, ${value.size} B]` : `0x${value.hex}`) : `${value.text}…`);
    }
    if (value.length <= 200 && !value.includes("\n")) return element("td", {}, value);
    const node = element("td", { class: "is-long" });
    const more = element("button", { type: "button", class: "dbm-more", "aria-expanded": "false" }, "Rozwiń");
    const text = document.createTextNode(`${value.slice(0, 120).replaceAll("\n", " ")}… `);
    more.addEventListener("click", () => {
      const open = more.getAttribute("aria-expanded") !== "true";
      more.setAttribute("aria-expanded", String(open));
      more.textContent = open ? "Zwiń" : "Rozwiń";
      text.data = open ? `${value} ` : `${value.slice(0, 120).replaceAll("\n", " ")}… `;
      node.classList.toggle("is-open", open);
    });
    node.append(text, more);
    return node;
  };
  const number = new Intl.NumberFormat("pl-PL");
  const block = (result) => {
    const box = element("section", { class: `dbm-card dbm-result${result.type === "error" ? " is-danger" : ""}` });
    box.append(element("pre", { class: "dbm-code" }, result.sql));
    if (result.type === "error") {
      box.append(element("p", { class: "dbm-error", role: "alert" }, result.error));
      return box;
    }
    const info = result.type === "done"
      ? `Wykonano. Zmienione wiersze: ${number.format(result.affected)}.`
      : result.rows.length === 0 ? "Zapytanie nie zwróciło wierszy."
      : result.truncated ? `Pokazano pierwsze ${number.format(result.rows.length)} wierszy. Pozostałe są w eksporcie albo po zwiększeniu limitu.`
      : `Wiersze: ${number.format(result.rows.length)}.`;
    const head = element("div", { class: "dbm-toolbar" }, element("span", {}, info), element("span", { class: "dbm-muted" }, `${String(result.time).replace(".", ",")} ms`));
    if (result.exportable && result.rows.length > 0) {
      ["csv", "json"].forEach((format) => {
        const button = element("button", { type: "button", class: "dbm-button is-quiet" }, icon("download"), format.toUpperCase());
        button.addEventListener("click", () => exportFile({ sql: result.sql, format, header: true, delimiter: ";", safe: true }));
        head.append(button);
      });
    }
    box.append(head);
    (result.warnings ?? []).forEach((warning) => box.append(element("p", { class: "dbm-warning" }, warning)));
    if (result.type === "rows" && result.rows.length > 0) {
      const grid = element("table", { class: "dbm-grid is-data", "data-sortable": "false" });
      const body = element("tbody");
      result.rows.forEach((row) => body.append(element("tr", {}, ...row.map(cell))));
      const numeric = result.columns.map((_, index) => result.rows.every((row) => row[index] === null || (typeof row[index] === "string" && /^-?\d+(\.\d+)?$/.test(row[index]))));
      const heads = result.columns.map((name, index) => {
        const button = element("button", { type: "button" }, name);
        button.addEventListener("click", () => {
          const ascending = button.parentElement.getAttribute("aria-sort") !== "ascending";
          $$("th", grid).forEach((other) => other.removeAttribute("aria-sort"));
          button.parentElement.setAttribute("aria-sort", ascending ? "ascending" : "descending");
          const text = (row) => row.cells[index].textContent;
          const compare = numeric[index] ? (a, b) => Number(text(a)) - Number(text(b)) : (a, b) => text(a).localeCompare(text(b), "pl");
          body.append(...[...body.rows].sort((a, b) => {
            const empty = Number(a.cells[index].classList.contains("is-null")) - Number(b.cells[index].classList.contains("is-null"));
            return empty || (ascending ? compare(a, b) : compare(b, a));
          }));
        });
        return element("th", numeric[index] ? { class: "is-number" } : {}, button);
      });
      grid.append(element("thead", {}, element("tr", {}, ...heads)), body);
      numeric.forEach((value, index) => { if (value) [...body.rows].forEach((row) => row.cells[index].classList.add("is-number")); });
      box.append(element("div", { class: "dbm-grid-scroll is-tall" }, grid));
    }
    return box;
  };

  const setup = (form, results) => {
    const button = $('[type="submit"]', form);
    const execute = async (sql) => {
      if (button.disabled) return;
      const text = sql ?? (code.selection().trim() !== "" ? code.selection() : code.get());
      if (text.trim() === "") { code.focus(); return; }
      button.disabled = true;
      results.replaceChildren(element("p", { class: "dbm-muted" }, "Wykonuję…"));
      const answer = await confirmed((confirm) => post({ action: "sql", sql: text, limit: form.elements.limit?.value ?? "100", confirm }));
      button.disabled = false;
      if (answer === null) { results.replaceChildren(element("p", { class: "dbm-muted" }, "Anulowano, niczego nie wykonano.")); return; }
      if (!answer.ok) { results.replaceChildren(element("p", { class: "dbm-error", role: "alert" }, answer.error)); return; }
      results.replaceChildren(...answer.results.map(block));
      if (answer.skipped > 0) results.append(element("p", { class: "dbm-warning" }, `Po błędzie pominięto instrukcje: ${answer.skipped}.`));
      if (answer.schema_changed) { api.reloadTree?.(); hints = null; }
      queries.recent = [{ sql: text, database: db, time: "teraz" }, ...queries.recent.filter((entry) => entry.sql !== text)].slice(0, 30);
      renderQueries();
    };
    const code = editor(form.elements.sql, () => execute());
    form.addEventListener("submit", (event) => { event.preventDefault(); execute(); });
    return { code, execute };
  };

  // --- Karta SQL ---
  const page = $('[data-dbm-sql="page"]');
  let main = null;
  if (page) {
    main = setup(page, $(".dbm-view > [data-dbm-results]"));
    $("[data-dbm-explain]", page).addEventListener("click", () => main.execute(`EXPLAIN ${main.code.selection().trim() || main.code.get().trim()}`));
    $("[data-dbm-clear]", page).addEventListener("click", () => { main.code.set(""); main.code.focus(); });
    $$("[data-dbm-insert]").forEach((button) => button.addEventListener("click", () => { main.code.insert(button.dataset.dbmInsert); main.code.focus(); }));

    const saved = $("[data-dbm-saved]", page);
    const remove = $("[data-dbm-delete-query]", page);
    const name = $("[data-dbm-query-name]", page);
    const current = () => queries.saved.find((entry) => String(entry.id) === saved.value);
    saved.addEventListener("change", () => {
      remove.hidden = !current();
      if (current()) main.code.set(current().sql);
    });
    remove.addEventListener("click", async () => {
      const answer = await post({ action: "query.delete", id: saved.value });
      if (!answer.ok) { notice("error", answer.error); return; }
      queries.saved = answer.saved;
      renderQueries();
      remove.hidden = true;
    });
    $("[data-dbm-save-query]", page).addEventListener("click", async () => {
      const answer = await post({ action: "query.save", label: name.value, sql: main.code.get() });
      if (!answer.ok) { notice("error", answer.error); return; }
      queries.saved = answer.saved;
      name.value = "";
      renderQueries();
      notice("success", "Zapisano zapytanie.");
    });
    name.addEventListener("keydown", (event) => { if (event.key === "Enter") { event.preventDefault(); $("[data-dbm-save-query]", page).click(); } });
    // „Wyjaśnij” z listy wierszy uruchamia wyłącznie odczyt.
    if (new URLSearchParams(window.location.search).get("run") === "1" && /^EXPLAIN SELECT /i.test(main.code.get().trim())) main.execute();
    else main.code.focus();
  }

  // --- Konsola ---
  const drawer = $("[data-dbm-console]");
  const area = $("textarea", drawer);
  area.value = storage.get(sessionStorage, DRAFT) ?? "";
  const consoleBody = $(".dbm-console-body", drawer);
  const toggle = $("[data-dbm-console-toggle]", drawer);
  const drawerSql = setup($("form", drawer), $("[data-dbm-results]", drawer));
  const show = (open) => {
    drawer.classList.toggle("is-open", open);
    root.classList.toggle("has-console", open);
    consoleBody.hidden = !open;
    $(".dbm-console-tabs", drawer).hidden = !open;
    toggle.setAttribute("aria-expanded", String(open));
    storage.set(sessionStorage, OPEN, open ? "1" : "");
    if (open) drawerSql.code.refresh?.();
  };
  const panel = (name) => {
    $$("[data-dbm-console-panel]", drawer).forEach((box) => { box.hidden = box.dataset.dbmConsolePanel !== name; });
    $$("[data-dbm-console-tab]", drawer).forEach((tab) => tab.setAttribute("aria-selected", String(tab.dataset.dbmConsoleTab === name)));
    if (name === "editor") drawerSql.code.refresh?.();
  };
  toggle.addEventListener("click", () => {
    const open = consoleBody.hidden;
    show(open);
    if (open) drawerSql.code.focus();
  });
  $$("[data-dbm-console-tab]", drawer).forEach((tab) => tab.addEventListener("click", () => panel(tab.dataset.dbmConsoleTab)));
  window.addEventListener("pagehide", () => storage.set(sessionStorage, DRAFT, drawerSql.code.get()));

  function renderQueries() {
    const list = (entries, empty) => {
      if (entries.length === 0) return [element("p", { class: "dbm-muted" }, empty)];
      return entries.map((entry) => {
        const button = element("button", { type: "button", title: "Wstaw do edytora" },
          element("strong", {}, entry.label ?? entry.time), element("code", {}, entry.sql.replace(/\s+/g, " ").slice(0, 240)), element("small", {}, entry.database || "serwer"));
        button.addEventListener("click", () => { drawerSql.code.set(entry.sql); panel("editor"); drawerSql.code.focus(); });
        return button;
      });
    };
    $('[data-dbm-console-panel="recent"]', drawer).replaceChildren(...list(queries.recent, "Nie wykonano jeszcze żadnych zapytań."));
    $('[data-dbm-console-panel="saved"]', drawer).replaceChildren(...list(queries.saved, "Zapytania zapisuje się w karcie SQL."));
    const select = $("[data-dbm-saved]");
    if (select) {
      const chosen = select.value;
      select.replaceChildren(element("option", { value: "" }, queries.saved.length > 0 ? "wybierz" : "brak"),
        ...queries.saved.map((entry) => element("option", { value: String(entry.id) }, entry.label)));
      select.value = queries.saved.some((entry) => String(entry.id) === chosen) ? chosen : "";
    }
  }
  renderQueries();
  // Rozmycie tła w niektórych motywach zmienia punkt odniesienia position: fixed, więc konsola stoi bezpośrednio w body.
  const portal = element("div", { class: "dbm dbm-portal" }, drawer);
  document.body.append(portal);
  const align = () => { drawer.style.left = `${Math.max(0, document.querySelector(".admin-sidebar")?.getBoundingClientRect().right ?? 0)}px`; };
  window.addEventListener("resize", align);
  align();
  if (storage.get(sessionStorage, OPEN) === "1") show(true);
})();
