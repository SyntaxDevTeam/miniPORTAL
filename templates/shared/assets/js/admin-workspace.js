(() => {
  const menus = [...document.querySelectorAll('[data-workspace-nav]')];
  if (menus.length === 0) return;

  const storageKey = 'miniportal.admin.menu.groups';
  const expanded = new Map();
  try {
    const stored = JSON.parse(sessionStorage.getItem(storageKey) || '[]');
    if (Array.isArray(stored)) {
      for (const entry of stored) {
        if (Array.isArray(entry) && typeof entry[0] === 'string' && typeof entry[1] === 'boolean') {
          expanded.set(entry[0], entry[1]);
        }
      }
    }
  } catch {
    // The navigation still works when storage is unavailable.
  }

  const fold = (text) => text.toLocaleLowerCase('pl').normalize('NFD').replace(/\p{M}/gu, '').replace(/ł/g, 'l').trim();
  const refreshMenus = [];
  const openedInCurrentPage = new Set();

  for (const menu of menus) {
    const input = menu.querySelector('[data-workspace-filter]');
    const empty = menu.querySelector('[data-workspace-no-results]');
    const groups = [...menu.querySelectorAll('[data-workspace-group]')];
    input.closest('.admin-nav-filter').hidden = false;

    const refresh = () => {
      const terms = fold(input.value).split(/\s+/).filter(Boolean);
      let found = false;
      for (const group of groups) {
        const groupName = group.dataset.workspaceGroup;
        const links = [...group.querySelectorAll('[data-workspace-link]')];
        for (const link of links) {
          const searchText = fold(groupName + ' ' + link.textContent);
          link.hidden = !terms.every((term) => searchText.includes(term));
        }
        group.hidden = links.every((link) => link.hidden);
        found ||= !group.hidden;

        const storedState = expanded.get(groupName);
        const defaultOpen = group.hasAttribute('data-workspace-default-open');
        const active = group.hasAttribute('data-workspace-active-group');
        group.open = terms.length > 0 ? !group.hidden
          : (active && !openedInCurrentPage.has(groupName)) || (storedState ?? defaultOpen);
      }
      empty.hidden = found || terms.length === 0;
    };

    for (const group of groups) {
      group.querySelector('summary').addEventListener('click', (event) => {
        if (input.value.trim() !== '') return;
        event.preventDefault();
        const name = group.dataset.workspaceGroup;
        openedInCurrentPage.add(name);
        expanded.set(name, !group.open);
        try {
          sessionStorage.setItem(storageKey, JSON.stringify([...expanded]));
        } catch {
          // Keep the choice for this page.
        }
        refreshMenus.forEach((update) => update());
      });
    }
    refreshMenus.push(refresh);
    input.addEventListener('input', refresh);
    refresh();
  }

  const drawer = document.getElementById('adminMobileSidebar');
  const toggle = document.querySelector('.admin-mobile-menu');
  if (!drawer || !toggle || !window.bootstrap) return;

  const mobile = window.matchMedia('(max-width: 991.98px)');
  const panel = window.bootstrap.Offcanvas.getOrCreateInstance(drawer);
  const revealActive = (container) => {
    const active = container?.querySelector('.admin-nav-link.active');
    if (!active) return;
    const top = active.getBoundingClientRect().top - container.getBoundingClientRect().top;
    if (top + active.offsetHeight > container.clientHeight) {
      container.scrollTop += top - container.clientHeight / 2;
    }
  };
  revealActive(document.querySelector('.admin-sidebar .admin-workspace-nav'));
  drawer.addEventListener('shown.bs.offcanvas', () => revealActive(drawer.querySelector('.offcanvas-body')));
  mobile.addEventListener('change', () => {
    if (!mobile.matches) panel.hide();
    else revealActive(drawer.querySelector('.offcanvas-body'));
  });

  let swipe = null;
  document.addEventListener('touchstart', (event) => {
    swipe = null;
    if (!mobile.matches || event.touches.length !== 1) return;

    const {clientX, clientY, identifier} = event.touches[0];
    const visible = drawer.classList.contains('show');
    const close = visible && drawer.contains(event.target)
      && !event.target.closest('input, button, select, textarea');
    const open = !visible && (toggle.contains(event.target)
      || (clientX >= 12 && clientX <= 32 && !event.target.closest('a, input, button, select, textarea, [contenteditable]')));
    if (close || open) swipe = {clientX, clientY, identifier, close};
  }, {passive: true});

  document.addEventListener('touchcancel', () => { swipe = null; }, {passive: true});
  document.addEventListener('touchend', (event) => {
    if (!swipe) return;
    const start = swipe;
    swipe = null;
    const end = [...event.changedTouches].find((touch) => touch.identifier === start.identifier);
    if (!end) return;

    const moved = (end.clientX - start.clientX) * (start.close ? -1 : 1);
    const drift = Math.abs(end.clientY - start.clientY);
    if (moved < 64 || moved < drift * 1.65) return;
    if (start.close) panel.hide();
    else toggle.click();
  }, {passive: true});
})();

(() => {
  const form = document.querySelector('[data-menu-layout]');
  if (!form) return;

  const container = form.querySelector('[data-menu-layout-groups]');
  const template = form.querySelector('[data-menu-layout-template]');
  const status = form.querySelector('[data-menu-layout-status]');
  const categories = form.querySelector('datalist');
  const groups = new Map([...container.children].map((group) => [group.dataset.menuLayoutGroup, group]));
  const rowsIn = (group) => group.querySelector('[data-menu-layout-rows]');
  const orderInput = (row) => row.querySelector('[data-menu-layout-order] input');
  const orderOf = (row) => Number(orderInput(row).value || orderInput(row).placeholder);

  const refresh = (group) => {
    const rows = [...rowsIn(group).children];
    group.hidden = rows.length === 0;
    group.querySelector('[data-menu-layout-count]').textContent = rows.length;
    rows.forEach((row, index) => {
      const position = row.querySelector('[data-menu-layout-position]');
      position.replaceChildren(...rows.map((_, slot) => new Option(String(slot + 1), String(slot))));
      position.value = String(index);
      position.disabled = rows.length === 1;
      position.parentElement.hidden = false;
      row.querySelector('[data-menu-layout-order]').hidden = true;
    });
  };

  const assignOrders = (rows, orders) => {
    const max = Number(orderInput(rows[0]).max);
    let previous = -1;
    rows.forEach((row, index) => {
      // Break ties between positions and leave enough valid values for the remaining rows.
      const order = Math.max(previous + 1, Math.min(orders[index], max - (rows.length - 1 - index)));
      if (order !== orderOf(row)) {
        const input = orderInput(row);
        input.value = order === Number(input.placeholder) ? '' : String(order);
      }
      previous = order;
    });
  };

  form.addEventListener('change', (event) => {
    const input = event.target;
    const row = input.closest('.admin-layout-row');
    if (!row) return;
    const source = row.closest('[data-menu-layout-group]');
    if (input.matches('[data-menu-layout-position]')) {
      const rows = [...rowsIn(source).children];
      const orders = rows.map(orderOf);
      const position = Number(input.value);
      const neighbor = rows[position];
      if (position < rows.indexOf(row)) neighbor.before(row);
      else neighbor.after(row);
      assignOrders([...rowsIn(source).children], orders);
      refresh(source);
      input.focus();
      return;
    }
    if (!input.matches('[data-menu-layout-category]')) return;

    const name = input.value.trim() || input.placeholder;
    if (name === source.dataset.menuLayoutGroup) return;
    let destination = groups.get(name);
    if (!destination) {
      destination = template.content.firstElementChild.cloneNode(true);
      destination.dataset.menuLayoutGroup = name;
      destination.querySelector('summary span').textContent = name;
      container.append(destination);
      groups.set(name, destination);
      if (![...categories.options].some((option) => option.value === name)) {
        categories.append(new Option('', name));
      }
    }
    const destinationRows = rowsIn(destination);
    const last = destinationRows.lastElementChild;
    const orders = [...destinationRows.children].map(orderOf);
    orders.push(last ? Math.max(orderOf(row), orderOf(last) + 1) : orderOf(row));
    const keepFocus = document.activeElement === input;
    destinationRows.append(row);
    assignOrders([...destinationRows.children], orders);
    refresh(source);
    refresh(destination);
    destination.open = true;
    if (keepFocus) input.focus();
    status.textContent = row.querySelector('strong').textContent + ' — przeniesiono do kategorii ' + name;
  });

  for (const group of groups.values()) refresh(group);
})();
