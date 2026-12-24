const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const path = require('node:path');

const template = fs.readFileSync(path.join(__dirname, '../../../install/src/template/actions/connection.tpl'), 'utf8');
const script = template.match(/<script[^>]*>([\s\S]*?)<\/script>/)[1].replaceAll('[+installMode+]', '0');

// Run the shipped handlers and XHR callbacks. Each request can be completed in any order.
function connectionForm() {
    const pending = [];
    const fields = {};
    function field(id) {
        return fields[id] ??= {
            value: 'example', style: {}, parentElement: { style: {} }, innerHTML: '',
            addEventListener(event, handler) { this[event] = handler; },
            set textContent(value) { this.innerHTML = value; },
            querySelector(selector) { return this.innerHTML.includes('id="' + selector.slice(1) + '"'); },
            focus() {},
        };
    }
    const form = field('install_form');
    for (const [, id] of template.matchAll(/<(?:input|select) [^>]*id="([^"]+)"/g)) {
        form[id] = field(id);
    }
    form.database_type.value = 'mysql';
    const document = {
        install: form, querySelectorAll: () => [],
        getElementById(id) {
            if (id === 'server_pass' && !field('serverstatus').querySelector('#server_pass')) return null;
            return field(id);
        },
    };
    class Request {
        open(method, url) { this.action = url.split('/').pop(); }
        setRequestHeader() {}
        send() { pending.push(this); }
        reply(response) {
            this.response = response;
            this.readyState = 4;
            this.onreadystatechange();
        }
    }
    vm.runInNewContext(script, { document, XMLHttpRequest: Request, window: { setTimeout() {} } });

    function take(action) {
        const request = pending.shift();
        assert.equal(request?.action, action);
        return request;
    }
    function start(button) {
        field(button).click({ preventDefault() {} });
        return take(button === 'servertest' ? 'collation' : 'databasetest');
    }
    return { field, form, pending, start, take };
}

const passed = '<span id="database_pass">OK</span><div id="database_warning">Different default</div>';

test('late collations cannot reset a newer database result or start another server check', () => {
    const { field, pending, start, take } = connectionForm();
    const old = start('servertest');
    start('servertest').reply('current options');
    take('servertest').reply('<span id="server_pass">OK</span>');
    start('databasetest').reply(passed);
    old.reply('outdated options');

    assert.equal(field('collation').innerHTML, 'current options');
    assert.equal(field('databasestatus').innerHTML, passed);
    assert.equal(field('nextlink').style.display, 'inline-block');
    assert.equal(pending.length, 0);
});

test('a late server failure cannot hide the current connection fields', () => {
    const { field, start, take } = connectionForm();
    start('servertest').reply('first options');
    const old = take('servertest');
    start('servertest').reply('second options');
    take('servertest').reply('<span id="server_pass">OK</span>');
    old.reply('<span id="server_fail">Error</span>');

    assert.equal(field('setCollation').style.display, 'block');
    assert.ok(field('serverstatus').querySelector('#server_pass'));
});

test('the database and server checks supersede each other', () => {
    const { field, start, take, pending } = connectionForm();
    start('servertest').reply('current options');
    take('servertest').reply('<span id="server_pass">OK</span>');
    const refresh = start('servertest');
    start('databasetest').reply(passed);
    refresh.reply('outdated options');
    assert.equal(field('databasestatus').innerHTML, passed);
    assert.equal(pending.length, 0);

    const database = start('databasetest');
    start('servertest').reply('new options');
    database.reply(passed);
    assert.equal(field('nextlink').style.display, 'none');
});

test('a newer check or an edit invalidates pending database and server requests', () => {
    const { field, form, pending, start } = connectionForm();
    const old = start('databasetest');
    start('databasetest').reply(passed);
    old.reply('<span id="database_fail">Error</span>');
    assert.equal(field('databasestatus').innerHTML, passed);

    const server = start('servertest');
    form.input({ target: { matches: selectors => selectors.includes('#databasehost') } });
    server.reply('outdated options');
    assert.equal(pending.length, 0);
    assert.equal(field('nextlink').style.display, 'none');
});
