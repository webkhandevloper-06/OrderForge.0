'use strict';

const numberMotion = (() => {
    const media = matchMedia('(prefers-reduced-motion: reduce)');
    const grouping = new Intl.NumberFormat('en-IN');
    const format = (value,kind) => {
        if (kind === 'integer') return grouping.format(value);
        const fraction = value % 100n;
        return '\u20b9' + grouping.format(value/100n) +
            (kind === 'fixed' || fraction ? '.'+String(fraction).padStart(2,'0') : '');
    };
    const count = (element,value,kind,duration = 760) => {
        const final = format(value,kind);
        if (media.matches || value === 0n) {
            element.textContent = final;
            return;
        }
        const start = performance.now();
        element.textContent = format(0n,kind);
        const tick = (now) => {
            const progress = Math.min(1,(now-start)/duration);
            if (progress === 1 || media.matches) {
                element.textContent = final;
                return;
            }
            const eased = 1-Math.pow(1-progress,3);
            const digits = value*BigInt(Math.floor(eased*10000))/10000n;
            element.textContent = format(digits,kind);
            requestAnimationFrame(tick);
        };
        requestAnimationFrame(tick);
    };
    const effects = new WeakMap();
    const update = (element,value) => {
        if (element.textContent === value) return;
        if (element instanceof HTMLOutputElement) element.value = value;
        else element.textContent = value;
        effects.get(element)?.cancel();
        if (!media.matches) {
            effects.set(element,element.animate([
                {opacity:.66,transform:'translateY(2px)'},{opacity:1,transform:'none'},
            ],{duration:160,easing:'ease-out'}));
        }
    };
    return { count,format,update };
})();

for (const counter of document.querySelectorAll('[data-count]')) {
    numberMotion.count(counter,BigInt(counter.dataset.count),counter.dataset.format);
}

const menu = document.querySelector('.menu-toggle');
const sidebar = document.querySelector('.sidebar');
const desktopMenu = document.querySelector('.desktop-menu');
if (desktopMenu) {
    desktopMenu.addEventListener('click', () => {
        const collapsed = document.body.classList.toggle('sidebar-collapsed');
        desktopMenu.setAttribute('aria-expanded', String(!collapsed));
        desktopMenu.setAttribute('aria-label', collapsed ? 'Expand sidebar' : 'Collapse sidebar');
    });
}
if (menu && sidebar) {
    const overlay = document.querySelector('.nav-scrim');
    const content = document.querySelector('#main-content');
    const mobile = matchMedia('(max-width: 750px)');
    const setMenu = (open) => {
        sidebar.classList.toggle('open', open);
        menu.setAttribute('aria-expanded', String(open));
        menu.setAttribute('aria-label', open ? 'Close navigation' : 'Open navigation');
        overlay.hidden = !open;
        content.inert = open;
        if (open) sidebar.querySelector('nav a')?.focus();
    };
    menu.addEventListener('click', () => setMenu(!sidebar.classList.contains('open')));
    overlay.addEventListener('click', () => { setMenu(false); menu.focus(); });
    mobile.addEventListener('change', () => setMenu(false));
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && sidebar.classList.contains('open')) {
            setMenu(false);
            menu.focus();
        }
    });
}

const passwordToggle = document.querySelector('[data-password-toggle]');
if (passwordToggle) {
    const password = document.getElementById(passwordToggle.getAttribute('aria-controls'));
    passwordToggle.hidden = false;
    passwordToggle.addEventListener('click', () => {
        const reveal = password.type === 'password';
        password.type = reveal ? 'text' : 'password';
        passwordToggle.textContent = reveal ? 'Hide' : 'Show';
        passwordToggle.setAttribute('aria-label', reveal ? 'Hide password' : 'Show password');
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
    const demand = document.querySelector('#order-units');
    const reserved = document.querySelector('#order-reserved');
    const production = document.querySelector('#order-production');
    const allocation = document.querySelector('#order-allocation');
    const formatMoney = (minor) => numberMotion.format(minor,'fixed');
    const requests = new WeakMap();
    const refresh = () => {
        let total = 0n;
        let unitsTotal = 0;
        let reserveTotal = 0;
        const rows = [...lines.children];
        const counts = new Map();
        for (const row of rows) {
            const id = row.querySelector('select').value;
            if (id) counts.set(id, (counts.get(id) ?? 0) + 1);
        }
        for (const row of rows) {
            const select = row.querySelector('select');
            const quantity = row.querySelector('input');
            const breakdown = row.querySelector('.line-breakdown');
            const feedback = row.querySelector('.line-feedback');
            const value = select.selectedOptions[0];
            const units = Number(quantity.value);
            const duplicate = (counts.get(select.value) ?? 0) > 1;
            select.setCustomValidity(duplicate ? 'Choose each product only once.' : '');
            row.querySelector('button').disabled = rows.length === 1;
            if (!value?.value || !quantity.validity.valid || !units || duplicate) {
                breakdown.hidden = true;
                feedback.textContent = duplicate ? 'Choose a different product for this line.' : '';
                continue;
            }
            const available = Number(value.dataset.stock);
            const reserve = Math.min(units, available);
            const price = BigInt(value.dataset.price);
            total += BigInt(units) * price;
            unitsTotal += units;
            reserveTotal += reserve;
            feedback.textContent = '';
            breakdown.hidden = false;
            breakdown.classList.toggle('has-shortage',units > reserve);
            const details = { price:formatMoney(price),requested:units,physical:value.dataset.physical,
                reserved:value.dataset.reserved,available,allocate:reserve,produce:units-reserve };
            for (const field of breakdown.querySelectorAll('[data-preview]')) {
                const next = String(details[field.dataset.preview]);
                if (field.textContent !== next) field.textContent = next;
            }
        }
        numberMotion.update(output,formatMoney(total));
        numberMotion.update(demand,numberMotion.format(unitsTotal,'integer'));
        numberMotion.update(reserved,numberMotion.format(reserveTotal,'integer'));
        numberMotion.update(production,numberMotion.format(unitsTotal-reserveTotal,'integer'));
        allocation.style.setProperty('--allocation',unitsTotal ? `${reserveTotal/unitsTotal*100}%` : '0%');
        allocation.classList.toggle('has-units',unitsTotal > 0);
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
            const query = new URLSearchParams({ page: 'availability', id: selected.value, detail: '1' });
            const response = await fetch('/?' + query, { headers: { Accept: 'application/json' }, signal: request.signal });
            if (response.ok && response.headers.get('Content-Type')?.includes('application/json')) {
                const data = await response.json();
                selected.dataset.stock = data.available;
                selected.dataset.price = data.price_cents;
                selected.dataset.physical = data.physical;
                selected.dataset.reserved = data.reserved;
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
