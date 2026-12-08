'use strict';

const menu = document.querySelector('.menu-toggle');
const sidebar = document.querySelector('.sidebar');
const desktopMenu = document.querySelector('.desktop-menu');
if (desktopMenu) {
    desktopMenu.addEventListener('click', () => {
        const collapsed = document.body.classList.toggle('sidebar-collapsed');
        desktopMenu.setAttribute('aria-expanded', String(!collapsed));
        desktopMenu.textContent = collapsed ? 'Expand sidebar' : 'Collapse sidebar';
    });
}
if (menu && sidebar) {
    const setMenu = (open) => {
        sidebar.classList.toggle('open', open);
        menu.closest('.topbar').classList.toggle('menu-open', open);
        menu.setAttribute('aria-expanded', String(open));
        menu.textContent = open ? 'Close' : 'Menu';
    };
    menu.addEventListener('click', () => setMenu(!sidebar.classList.contains('open')));
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && sidebar.classList.contains('open')) {
            setMenu(false);
            menu.focus();
        }
    });
}

const clock = document.querySelector('#clock');
if (clock) {
    const formatter = new Intl.DateTimeFormat(undefined, { hour: '2-digit', minute: '2-digit', second: '2-digit' });
    const tick = () => {
        const now = new Date();
        clock.dateTime = now.toISOString();
        clock.textContent = formatter.format(now);
        clock.classList.toggle('tick', now.getSeconds() % 2 === 0);
    };
    tick();
    setInterval(tick, 1000);
}

for (const toast of document.querySelectorAll('.toast')) {
    toast.querySelector('button').addEventListener('click', () => toast.remove());
    setTimeout(() => { if (!toast.contains(document.activeElement)) toast.remove(); }, 8000);
}
const confirmation = document.querySelector('#confirm-dialog');
let pendingConfirmation;
let confirmedForm;
for (const form of document.querySelectorAll('[data-confirm]')) {
    form.addEventListener('submit', (event) => {
        if (confirmedForm === form) return;
        if (!confirmation?.showModal) {
            if (!window.confirm(form.dataset.confirm)) event.preventDefault();
            return;
        }
        event.preventDefault();
        pendingConfirmation = { form, submitter: event.submitter };
        confirmation.querySelector('#confirm-message').textContent = form.dataset.confirm;
        confirmation.returnValue = 'cancel';
        confirmation.showModal();
    });
}
confirmation?.addEventListener('close', () => {
    const pending = pendingConfirmation;
    pendingConfirmation = undefined;
    if (confirmation.returnValue !== 'confirm' || !pending) return;
    confirmedForm = pending.form;
    try {
        pending.form.requestSubmit(pending.submitter || undefined);
    } finally {
        confirmedForm = undefined;
    }
});
for (const button of document.querySelectorAll('[data-print]')) {
    button.addEventListener('click', () => window.print());
}
for (const region of document.querySelectorAll('[data-filter]')) {
    const search = region.querySelector('[data-search]');
    const status = region.querySelector('[data-status]');
    const rows = [...region.querySelectorAll('tbody tr')];
    const refresh = () => {
        const query = search.value.toLowerCase().trim();
        const desired = status?.value.toLowerCase();
        for (const row of rows) {
            row.hidden = !row.textContent.toLowerCase().includes(query) ||
                Boolean(desired && row.querySelector('.badge')?.textContent.toLowerCase() !== desired);
        }
        region.querySelector('.empty').hidden = rows.some((row) => !row.hidden);
    };
    search.addEventListener('input', refresh);
    status?.addEventListener('change', refresh);
}
for (const [selector, pattern, message] of [
    ['[data-sku]', /^[A-Za-z0-9][A-Za-z0-9._-]*$/, 'Use letters, numbers, dots, underscores or hyphens.'],
    ['[data-phone]', /^[+0-9][0-9 ()-]{5,29}$/, 'Enter a valid phone number.'],
]) {
    for (const input of document.querySelectorAll(selector)) {
        input.addEventListener('input', () => input.setCustomValidity(input.value && !pattern.test(input.value) ? message : ''));
    }
}

const orderForm = document.querySelector('#order-form');
if (orderForm) {
    const lines = document.querySelector('#order-lines');
    const add = document.querySelector('#add-line');
    const output = document.querySelector('#order-total');
    const template = document.querySelector('#order-line');
    const requests = new WeakMap();
    const refresh = () => {
        let total = 0n;
        const rows = [...lines.children];
        const counts = new Map();
        for (const row of rows) {
            const id = row.querySelector('select').value;
            if (id) counts.set(id, (counts.get(id) ?? 0) + 1);
        }
        for (const row of rows) {
            const select = row.querySelector('select');
            const quantity = row.querySelector('input');
            const preview = row.querySelector('output');
            const value = select.selectedOptions[0];
            const units = Number(quantity.value);
            const duplicate = (counts.get(select.value) ?? 0) > 1;
            select.setCustomValidity(duplicate ? 'Choose each product only once.' : '');
            row.querySelector('button').disabled = rows.length === 1;
            if (!value?.value || !quantity.validity.valid || !units || duplicate) {
                preview.textContent = duplicate ? 'Duplicate product' : '';
                continue;
            }
            const reserve = Math.min(units, Number(value.dataset.stock));
            total += BigInt(units) * BigInt(value.dataset.price);
            preview.textContent = `${reserve} reserve / ${units - reserve} produce`;
        }
        output.value = `INR ${total / 100n}.${String(total % 100n).padStart(2, '0')}`;
        add.disabled = rows.length >= 50;
    };
    add.addEventListener('click', () => {
        lines.append(template.content.cloneNode(true));
        lines.lastElementChild.querySelector('select').focus();
        refresh();
    });
    lines.addEventListener('click', (event) => {
        const button = event.target.closest('.remove-line');
        if (button && lines.children.length > 1) {
            button.closest('.order-line').remove();
            add.focus();
            refresh();
        }
    });
    orderForm.addEventListener('input', refresh);
    orderForm.addEventListener('change', refresh);
    lines.addEventListener('change', async (event) => {
        const select = event.target.closest('select');
        const selected = select?.selectedOptions[0];
        if (!selected?.value) return;
        requests.get(select)?.abort();
        const request = new AbortController();
        requests.set(select, request);
        const line = select.closest('.order-line');
        line.dataset.loading = 'true';
        line.setAttribute('aria-busy','true');
        try {
            const query = new URLSearchParams({ page: 'availability', id: selected.value });
            const response = await fetch('/?' + query, { headers: { Accept: 'application/json' }, signal: request.signal });
            if (response.ok && response.headers.get('Content-Type')?.includes('application/json')) {
                const data = await response.json();
                selected.dataset.stock = data.available;
                selected.dataset.price = data.price_cents;
                refresh();
            }
        } catch {
            // The page snapshot remains available when the preview request fails.
        } finally {
            if (requests.get(select) === request) {
                delete line.dataset.loading;
                line.removeAttribute('aria-busy');
            }
        }
    });
    refresh();
}
