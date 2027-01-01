/* Manager SQL: diagram relacji z przeciąganiem tabel. Układ zostaje w przeglądarce. */
(() => {
  const api = window.miniportalDatabase;
  const board = document.querySelector("[data-dbm-diagram]");
  if (!api || !board) return;
  const { $, $$, storage, db } = api;
  const canvas = $(".dbm-diagram-canvas", board);
  const svg = $("svg", canvas);
  const relations = JSON.parse($("[data-dbm-relations]").textContent);
  const nodes = new Map($$("[data-dbm-node]", canvas).map((node) => [node.dataset.dbmNode, node]));
  const KEY = `miniportal.dbm.diagram.${db}`;
  const related = new Set(relations.flatMap((relation) => [relation.table, relation.ref_table]));
  let places = {};
  try { places = JSON.parse(storage.get(localStorage, KEY) ?? "{}"); } catch { /* uszkodzony układ */ }

  const visible = () => [...nodes].filter(([, node]) => !node.hidden);
  const place = (node, x, y) => {
    node.style.left = `${Math.max(0, x)}px`;
    node.style.top = `${Math.max(0, y)}px`;
  };
  /** Kolumny według głębokości relacji: tabele wskazywane po lewej, zależne po prawej. */
  const arrange = (force = false) => {
    const depth = new Map();
    const level = (name, path = new Set()) => {
      if (depth.has(name)) return depth.get(name);
      if (path.has(name)) return 0;
      path.add(name);
      const parents = relations.filter((relation) => relation.table === name && relation.ref_table !== name && nodes.has(relation.ref_table));
      const value = parents.length === 0 ? 0 : 1 + Math.max(...parents.map((relation) => level(relation.ref_table, path)));
      path.delete(name);
      depth.set(name, value);
      return value;
    };
    const lanes = [];
    const alone = [];
    visible().forEach(([name]) => { if (related.has(name)) (lanes[level(name)] ??= []).push(name); else alone.push(name); });
    let left = 24;
    let bottom = 24;
    const limit = 1400;
    lanes.filter(Boolean).forEach((lane) => {
      let top = 24;
      lane.forEach((name) => {
        const node = nodes.get(name);
        if (top > 24 && top + node.offsetHeight > limit) { left += 300; top = 24; }
        if (force || !places[name]) place(node, left, top);
        top += node.offsetHeight + 28;
        bottom = Math.max(bottom, top);
      });
      left += 300;
    });
    // Tabele bez relacji stoją pod diagramem w równych wierszach.
    const perRow = Math.max(3, Math.floor((left - 24) / 260), Math.floor(board.clientWidth / 260));
    for (let index = 0; index < alone.length; index += perRow) {
      const row = alone.slice(index, index + perRow).map((name) => nodes.get(name));
      row.forEach((node, column) => { if (force || !places[node.dataset.dbmNode]) place(node, 24 + column * 260, bottom); });
      bottom += Math.max(...row.map((node) => node.offsetHeight)) + 28;
    }
    Object.entries(places).forEach(([name, [x, y]]) => { if (!force && nodes.has(name)) place(nodes.get(name), x, y); });
  };
  const draw = () => {
    const shown = visible();
    const width = Math.max(board.clientWidth, ...shown.map(([, node]) => node.offsetLeft + node.offsetWidth + 60));
    const height = Math.max(board.clientHeight, ...shown.map(([, node]) => node.offsetTop + node.offsetHeight + 60));
    canvas.style.width = `${width}px`;
    canvas.style.height = `${height}px`;
    svg.setAttribute("viewBox", `0 0 ${width} ${height}`);
    svg.replaceChildren(...relations.flatMap((relation) => {
      const from = nodes.get(relation.table);
      const to = nodes.get(relation.ref_table);
      if (!from || !to || from.hidden || to.hidden) return [];
      const line = (node, column) => {
        const row = $$("li", node).find((entry) => entry.dataset.column === column && !entry.hidden);
        return node.offsetTop + (row ? row.offsetTop + row.offsetHeight / 2 : 18);
      };
      const y1 = line(from, relation.columns[0]);
      const y2 = line(to, relation.ref_columns[0]);
      const right = to.offsetLeft > from.offsetLeft + from.offsetWidth / 2;
      const x1 = from.offsetLeft + (right ? from.offsetWidth : 0);
      const x2 = to.offsetLeft + (from === to ? 0 : right ? 0 : to.offsetWidth);
      const bend = Math.max(40, Math.abs(x2 - x1) / 2);
      const make = (tag, attributes) => {
        const shape = document.createElementNS("http://www.w3.org/2000/svg", tag);
        Object.entries(attributes).forEach(([key, value]) => shape.setAttribute(key, value));
        return shape;
      };
      const control1 = right ? x1 + bend : x1 - bend;
      const control2 = from === to ? x2 - bend : right ? x2 - bend : x2 + bend;
      return [make("path", { d: `M${x1} ${y1} C${control1} ${y1} ${control2} ${y2} ${x2} ${y2}` }), make("circle", { cx: x2, cy: y2, r: 4 })];
    }));
  };
  const save = () => {
    places = Object.fromEntries([...nodes].filter(([, node]) => node.style.left !== "").map(([name, node]) => [name, [Number.parseInt(node.style.left, 10), Number.parseInt(node.style.top, 10)]]));
    storage.set(localStorage, KEY, JSON.stringify(places));
  };

  canvas.addEventListener("pointerdown", (event) => {
    const head = event.target.closest("h3");
    if (!head || event.button !== 0) return;
    const node = head.closest("article");
    const start = { x: event.clientX, y: event.clientY, left: node.offsetLeft, top: node.offsetTop };
    let moved = false;
    const move = (next) => {
      if (!moved && Math.hypot(next.clientX - start.x, next.clientY - start.y) < 4) return;
      moved = true;
      node.classList.add("is-dragged");
      place(node, start.left + next.clientX - start.x, start.top + next.clientY - start.y);
      draw();
    };
    const stop = () => {
      window.removeEventListener("pointermove", move);
      window.removeEventListener("pointerup", stop);
      window.removeEventListener("pointercancel", stop);
      node.classList.remove("is-dragged");
      if (moved) {
        save();
        head.addEventListener("click", (click) => click.preventDefault(), { once: true, capture: true });
      }
    };
    event.preventDefault();
    window.addEventListener("pointermove", move);
    window.addEventListener("pointerup", stop);
    window.addEventListener("pointercancel", stop);
  });
  $("[data-dbm-diagram-reset]").addEventListener("click", () => { places = {}; storage.set(localStorage, KEY, "{}"); arrange(true); draw(); });
  $("[data-dbm-diagram-keys]").addEventListener("change", (event) => {
    $$("li", canvas).forEach((row) => { row.hidden = event.target.checked && !row.classList.contains("is-key"); });
    arrange();
    draw();
  });
  $("[data-dbm-diagram-related]").addEventListener("change", (event) => {
    nodes.forEach((node, name) => { node.hidden = event.target.checked && !related.has(name); });
    arrange();
    draw();
  });
  window.addEventListener("resize", draw);
  arrange();
  draw();
})();
