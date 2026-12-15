const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const WIDTH = 100;

// Enough of the DOM for a menu bar whose entries stand side by side.
class Element {
    constructor(id, className = '') {
        Object.assign(this, {id, className, parentElement: null, children: [], handlers: {}, dataset: {}, draggable: false});
        this.classList = {add() {}, remove() {}};
    }
    addEventListener(type, handler) { this.handlers[type] = handler; }
    append(...items) { items.forEach((item) => this.insertBefore(item, null)); return this; }
    appendChild(item) { return this.insertBefore(item, null); }
    insertBefore(item, before) {
        if (item.parentElement) item.parentElement.children = item.parentElement.children.filter((child) => child !== item);
        item.parentElement = this;
        this.children.splice(before ? this.children.indexOf(before) : this.children.length, 0, item);
        return item;
    }
    get nextSibling() { return this.parentElement.children[this.parentElement.children.indexOf(this) + 1] || null; }
    contains(item) { return !!item && (item === this || this.contains(item.parentElement)); }
    closest(selector) {
        const match = selector === 'li' ? this.id !== '' : selector.includes('.sub-menu') && this.className === 'sub-menu';
        return match ? this : this.parentElement && this.parentElement.closest(selector);
    }
    querySelectorAll() { return this.children.flatMap((child) => (child.id ? [child] : []).concat(child.querySelectorAll())); }
    getBoundingClientRect() { return {left: this.parentElement.children.indexOf(this) * WIDTH, top: 0, width: WIDTH, height: 30}; }
}

function setup(answer) {
    const li = Object.fromEntries(['bars', 'site', 'tools', 'users', 'a', 'b', 'chunk1'].map((id) => [id, new Element(id)]));
    li.tools.append(new Element('').append(li.a, li.b));
    li.a.append(new Element('', 'sub-menu').append(li.chunk1));
    const nav = new Element('').append(li.bars, li.site, li.tools, li.users);
    const requests = [];
    const alerts = [];
    const clicks = [];
    const document = {
        activeElement: null, addEventListener: (type, handler) => clicks.push(handler), querySelectorAll: () => [],
        querySelector: (selector) => selector.includes('#nav') ? nav : {content: 'token'}
    };
    const window = {evo: {EVO_MANAGER_URL: '/manager/', config: {}, lang: {menu_order_error: 'not saved'}}, alert: (text) => alerts.push(text),
        location: {reload: () => requests.push('reload')}};
    vm.runInNewContext(fs.readFileSync(path.join(__dirname, '../menu-order.js'), 'utf8'), {
        window, document, Element, URLSearchParams, SyntaxError, getComputedStyle: () => ({direction: 'ltr'}),
        fetch: async (url, options) => { requests.push({url, options}); return {json: async () => answer()}; }
    });
    const fire = (type, target, extra = {}) => {
        const event = {
            target, preventDefault() { this.prevented = true; }, stopPropagation() { this.stopped = true; },
            dataTransfer: {data: {'text/uri-list': 'index.php?a=2'}, clearData() { this.data = {}; }, setData(type, value) { this.data[type] = value; }}, ...extra
        };
        nav.handlers[type](event);
        return event;
    };
    const drop = (item, over) => {
        fire('dragstart', item);
        fire('dragover', over, {clientX: over.getBoundingClientRect().left + 10});
        fire('drop', item);
        fire('dragend', item);
    };
    const operate = (operation) => {
        const link = new Element('');
        link.dataset.menuOrderOperation = operation;
        link.closest = () => link;
        clicks[0]({target: link, preventDefault() {}});
    };
    return {li, requests, alerts, fire, drop, operate, order: (list = nav) => list.children.map((item) => item.id).join()};
}

const settled = () => new Promise((resolve) => setImmediate(resolve));
const saved = () => ({success: true, personal: true, site: false});

// Answers that arrive when the test says so, in the order of the requests.
function deferred() {
    const waiting = [];
    return {
        answer: () => new Promise((resolve) => waiting.push(resolve)),
        async reply(result) { waiting.shift()(result); await settled(); }
    };
}
const sent = (request) => request.options.body.getAll('entries[]').join();

test('a dropped entry moves in its menu and the new order is posted with the token', async () => {
    const {li, requests, fire, order} = setup(saved);
    const start = fire('dragstart', li.users);
    assert.deepEqual(Object.keys(start.dataTransfer.data), ['application/x-evo-menu'], 'the address of the link would open on drop');
    assert.equal(fire('dragover', li.site, {clientX: WIDTH + 10}).prevented, true);
    assert.equal(order(), 'bars,users,site,tools');
    assert.equal(fire('focusout', li.users).stopped, true, 'the Evo UI menu must stay open');
    fire('drop', li.users);
    fire('dragend', li.users);
    await settled();
    assert.equal(requests.length, 1);
    assert.equal(requests[0].options.method, 'POST');
    assert.equal(requests[0].options.headers['X-CSRF-TOKEN'], 'token');
    assert.equal(requests[0].options.body.get('parent'), 'main');
    assert.deepEqual(requests[0].options.body.getAll('entries[]'), ['users', 'site', 'tools']);
    assert.notEqual(fire('focusout', li.users).stopped, true);
});

test('an entry of a submenu is posted under its parent and does not leave it', async () => {
    const {li, requests, fire, order} = setup(saved);
    fire('dragstart', li.b);
    assert.notEqual(fire('dragover', li.site, {clientX: WIDTH}).prevented, true);
    fire('dragover', li.a, {clientX: 10});
    fire('drop', li.b);
    fire('dragend', li.b);
    await settled();
    assert.equal(order(), 'bars,site,tools,users');
    assert.equal(requests[0].options.body.get('parent'), 'tools');
    assert.deepEqual(requests[0].options.body.getAll('entries[]'), ['b', 'a']);
});

test('a cancelled drag puts the entry back and saves nothing', async () => {
    const {li, requests, fire, order} = setup(saved);
    fire('dragstart', li.users);
    fire('dragover', li.site, {clientX: WIDTH + 10});
    fire('dragend', li.users);
    await settled();
    assert.equal(order(), 'bars,site,tools,users');
    assert.equal(requests.length, 0);
});

test('a refused or broken answer puts the entry back and says so', async () => {
    for (const [answer, message] of [
        [() => ({success: false, message: 'refused'}), 'refused'],
        [() => ({success: false}), 'not saved'],
        [() => { throw new SyntaxError('a login page'); }, 'not saved']
    ]) {
        const {li, alerts, fire, order} = setup(answer);
        fire('dragstart', li.users);
        fire('dragover', li.site, {clientX: WIDTH + 10});
        fire('drop', li.users);
        fire('dragend', li.users);
        await settled();
        assert.equal(order(), 'bars,site,tools,users');
        assert.deepEqual(alerts, [message]);
    }
});

test('a drop made while a save is pending is sent after it, in any menu', async () => {
    const {answer, reply} = deferred();
    const {li, requests, alerts, drop, order} = setup(answer);
    drop(li.users, li.site);
    drop(li.tools, li.users);
    drop(li.b, li.a);
    await settled();
    assert.deepEqual(requests.map(sent), ['users,site,tools'], 'an older request must not be able to finish last');
    await reply(saved());
    assert.deepEqual(requests.map(sent), ['users,site,tools', 'tools,users,site']);
    await reply(saved());
    await reply(saved());
    assert.deepEqual(requests.map(sent), ['users,site,tools', 'tools,users,site', 'b,a']);
    assert.equal(order(), 'bars,tools,users,site');
    assert.deepEqual(alerts, []);
});

test('a late refusal does not undo a newer drop', async () => {
    const {answer, reply} = deferred();
    const {li, alerts, drop, order} = setup(answer);
    drop(li.users, li.site);
    drop(li.tools, li.users);
    await settled();
    await reply({success: false, message: 'refused'});
    assert.equal(order(), 'bars,tools,users,site');
    await reply(saved());
    assert.equal(order(), 'bars,tools,users,site');
    assert.deepEqual(alerts, [], 'the newer order holds the refused move');
});

test('a refusal goes back to the last order the server has', async () => {
    for (const [first, expected] of [[saved(), 'bars,users,site,tools'], [{success: false}, 'bars,site,tools,users']]) {
        const {answer, reply} = deferred();
        const {li, alerts, drop, order} = setup(answer);
        drop(li.users, li.site);
        drop(li.tools, li.users);
        await settled();
        await reply(first);
        await reply({success: false, message: 'refused'});
        assert.equal(order(), expected);
        assert.deepEqual(alerts, ['refused']);
    }
});

test('a refusal during the next drag leaves the dragged entry alone', async () => {
    const {answer, reply} = deferred();
    const {li, fire, drop, order} = setup(answer);
    drop(li.users, li.site);
    fire('dragstart', li.tools);
    fire('dragover', li.users, {clientX: WIDTH + 10});
    await settled();
    await reply({success: false, message: 'refused'});
    assert.equal(order(), 'bars,tools,users,site');
    fire('dragend', li.tools);
    assert.equal(order(), 'bars,site,tools,users', 'cancelled, so back to the stored order');
});

test('reset waits for a pending save, and the reload for a later drop', async () => {
    const {answer, reply} = deferred();
    const {li, requests, drop, operate} = setup(answer);
    drop(li.users, li.site);
    operate('reset');
    drop(li.tools, li.users);
    await settled();
    assert.equal(requests.length, 1);
    await reply(saved());
    assert.equal(requests[1].options.body.get('operation'), 'reset');
    await reply(saved());
    assert.equal(requests.length, 3);
    assert.equal(sent(requests[2]), 'tools,users,site');
    await reply(saved());
    assert.equal(requests[3], 'reload');
});

test('the sidebar toggle and the elements loaded on hover do not move', () => {
    const {li, fire} = setup(saved);
    assert.deepEqual(Object.values(li).filter((item) => item.draggable).map((item) => item.id), ['site', 'tools', 'users', 'a', 'b']);
    assert.equal(fire('dragstart', li.bars).prevented, true);
    assert.equal(fire('dragstart', li.chunk1).prevented, true);
});
