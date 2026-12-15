/**
 * Orders the manager menu by drag and drop: an entry moves among the entries of its own menu, and the
 * order is stored as the manager's own when it is dropped. Works on the markup of both topbars.
 */
(function (w, d) {
    'use strict';

    const nav = d.querySelector('#mainMenu #nav');
    if (!nav) return;

    let dragged = null;
    let before = [];
    let dropped = false;
    let focused = null;

    let writes = Promise.resolve();
    const stored = new Map(); // menu => entries in the order the server has
    const latest = new Map(); // menu => entries as last dropped

    // lists loaded on hover hold elements of the site, not entries of the menu
    const movable = (li) => !!li && li.id !== '' && li.id !== 'bars' && nav.contains(li)
        && !li.closest('.sub-menu, [data-evo-menu-results]');
    const entries = (list) => Array.from(list.children).filter(movable);
    const entryOf = (target) => {
        const li = target instanceof Element ? target.closest('li') : target.parentElement && target.parentElement.closest('li');
        return movable(li) ? li : null;
    };
    const parentOf = (li) => li.parentElement === nav ? 'main' : li.parentElement.closest('li').id;

    function restore(list, order) {
        order.forEach((li) => list.appendChild(li));
    }

    // One at a time, in the order they were made: all menus share one stored value.
    function post(operation, fields) {
        const body = new URLSearchParams({operation: operation});
        (fields || []).forEach(([name, value]) => body.append(name, value));
        const write = writes.then(() => send(body));
        writes = write.catch(() => {});
        return write;
    }

    async function send(body) {
        const response = await fetch(w.evo.EVO_MANAGER_URL + 'index.php?a=203', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': d.querySelector('meta[name="csrf-token"]')?.content || w.evo.config.csrf_token
            },
            body: body
        });
        // an expired session answers with a page, not with JSON
        const result = await response.json();
        if (!result.success) throw new Error(result.message || '');
        d.querySelectorAll('[data-menu-order]').forEach((li) => { li.hidden = !result[li.dataset.menuOrder]; });
    }

    function failed(error) {
        w.alert(error instanceof SyntaxError || !error.message ? w.evo.lang.menu_order_error : error.message);
    }

    function save(list, parent, previous) {
        const order = Array.from(list.children);
        if (!stored.has(list)) stored.set(list, previous);
        latest.set(list, order);
        post('save', [['parent', parent]].concat(entries(list).map((item) => ['entries[]', item.id]))).then(
            () => { stored.set(list, order); },
            (error) => {
                // a later drop in this menu carries this move as well
                if (latest.get(list) !== order) return;
                if (dragged && dragged.parentElement === list) before = stored.get(list);
                else restore(list, stored.get(list));
                failed(error);
            }
        );
    }

    nav.querySelectorAll('li').forEach((li) => { if (movable(li)) li.draggable = true; });

    nav.addEventListener('dragstart', (event) => {
        const li = entryOf(event.target);
        if (!li || entries(li.parentElement).length < 2) {
            event.preventDefault();
            return;
        }
        dragged = li;
        dropped = false;
        focused = li.contains(d.activeElement) ? d.activeElement : null;
        before = Array.from(li.parentElement.children);
        // replaces the address of the link, which the page in the main frame would open on drop
        event.dataTransfer.clearData();
        event.dataTransfer.setData('application/x-evo-menu', li.id);
        event.dataTransfer.effectAllowed = 'move';
        li.classList.add('menu-dragged');
    });

    nav.addEventListener('dragover', (event) => {
        if (!dragged) return;
        const list = dragged.parentElement;
        let over = entryOf(event.target);
        while (over && over.parentElement !== list) over = entryOf(over.parentElement);
        if (!over) return;
        event.preventDefault();
        event.dataTransfer.dropEffect = 'move';
        if (over === dragged) return;

        const box = over.getBoundingClientRect();
        const own = dragged.getBoundingClientRect();
        const row = Math.abs(box.top - own.top) < Math.min(box.height, own.height) / 2;
        let first = row ? event.clientX < box.left + box.width / 2 : event.clientY < box.top + box.height / 2;
        if (row && getComputedStyle(list).direction === 'rtl') first = !first;
        const place = first ? over : over.nextSibling;
        if (place !== dragged && place !== dragged.nextSibling) list.insertBefore(dragged, place);
    });

    // a moved entry loses the focus, and the Evo UI menu closes when the focus leaves it
    nav.addEventListener('focusout', (event) => { if (dragged) event.stopPropagation(); });

    nav.addEventListener('drop', (event) => {
        if (!dragged) return;
        event.preventDefault();
        dropped = true;
    });

    nav.addEventListener('dragend', () => {
        if (!dragged) return;
        const li = dragged;
        const list = li.parentElement;
        const previous = before;
        li.classList.remove('menu-dragged');
        if (!dropped) restore(list, previous);
        if (focused) focused.focus({preventScroll: true});
        dragged = null;
        if (previous.every((item, index) => item === list.children[index])) return;
        save(list, parentOf(li), previous);
    });

    d.addEventListener('click', (event) => {
        const link = event.target instanceof Element && event.target.closest('[data-menu-order-operation]');
        if (!link) return;
        event.preventDefault();
        if (link.dataset.confirm && !w.confirm(link.dataset.confirm)) return;
        const operation = link.dataset.menuOrderOperation;
        // a drop made meanwhile is written before the page goes
        post(operation).then(() => { if (operation !== 'publish') writes.then(() => w.location.reload()); }, failed);
    });
})(window, document);
