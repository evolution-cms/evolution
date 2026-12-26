const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const read = (file) => fs.readFileSync(path.join(__dirname, '..', 'browser', file), 'utf8');

// uploadFiles() against a server that answers by name and on_conflict, and a user who answers `answers` in turn;
// `changes`: how many times the file on the server changes while the dialog is open
function upload(names, taken, answers, changes = 0) {
  const sent = [];
  const asked = [];
  const dirs = [];
  let alerted = null;
  let revision = 1;
  const chain = { show: () => chain, hide: () => chain, html: () => chain };
  const $ = () => chain;
  $.parseJSON = JSON.parse;
  class XHR {
    constructor() { this.upload = { addEventListener: () => {} }; }
    open() {}
    send(data) {
      const name = data.get('file').name;
      const mode = data.get('on_conflict');
      const approved = data.get('approved');
      sent.push(name + ':' + mode + (approved ? ':' + approved : ''));
      dirs.push(data.get('dir'));
      const conflict = taken.includes(name) && (mode === 'ask' || (mode === 'overwrite' && approved !== 'r' + revision));
      this.status = 200;
      this.responseText = JSON.stringify(conflict
        ? { success: false, conflict: true, name, overwrite: true, revision: 'r' + revision, message: 'taken' }
        : { success: true, message: '' });
      setImmediate(() => this.onload());
    }
  }
  class Form {
    constructor() { this.values = {}; }
    append(key, value, name) { this.values[key] = name === undefined ? value : { name }; }
    get(key) { return this.values[key]; }
  }
  const browser = {};
  vm.runInNewContext(read('uploader.js'), { browser, $, XMLHttpRequest: XHR, FormData: Form, window: {}, Promise });
  return new Promise((resolve) => {
    Object.assign(browser, {
      dir: 'files',
      access: { files: { upload: true } },
      canWriteCurrentDirectory: () => true,
      label: (text) => text,
      baseGetData: (act) => act,
      fadeFiles: () => {},
      refresh: () => setImmediate(() => resolve({ sent, asked, alerted, dirs })),
      clearUpload: () => {},
      alert: (msg) => { alerted = msg; },
      askUploadConflict: (name, canOverwrite, callBack) => {
        asked.push(name);
        browser.dir = 'files/elsewhere'; // another folder is opened before the answer
        if (changes-- > 0) revision++;
        callBack(answers.shift());
      },
    });
    browser.uploadFiles(names.map((name) => ({ name, type: 'text/plain', size: 1 })));
  });
}

test('a free name is uploaded without a question', async () => {
  assert.deepEqual(await upload(['a.txt'], [], []), { sent: ['a.txt:ask'], asked: [], alerted: null, dirs: ['files'] });
});

test('the answer is sent again with the file', async () => {
  const result = await upload(['a.txt', 'b.txt'], ['a.txt', 'b.txt'], ['overwrite', 'rename']);

  assert.deepEqual(result.sent, ['a.txt:ask', 'a.txt:overwrite:r1', 'b.txt:ask', 'b.txt:rename']);
  assert.equal(result.alerted, null);
});

test('the answer and the rest of the batch go to the folder the upload started in', async () => {
  const result = await upload(['a.txt', 'b.txt'], ['a.txt'], ['overwrite']);

  assert.deepEqual(result.dirs, ['files', 'files', 'files']);
});

test('a file that changed before the answer is asked about again, and can still be cancelled', async () => {
  const again = await upload(['a.txt'], ['a.txt'], ['overwrite', 'overwrite'], 1);
  assert.deepEqual(again.sent, ['a.txt:ask', 'a.txt:overwrite:r1', 'a.txt:overwrite:r2']);
  assert.deepEqual(again.asked, ['a.txt', 'a.txt']);

  const cancelled = await upload(['a.txt'], ['a.txt'], ['overwrite', 'cancel'], 1);
  assert.deepEqual(cancelled.sent, ['a.txt:ask', 'a.txt:overwrite:r1']);
  assert.equal(cancelled.alerted, null);
});

test('cancel leaves out that file, without an error, and goes on with the next', async () => {
  const result = await upload(['a.txt', 'b.txt'], ['a.txt'], ['cancel']);

  assert.deepEqual(result.sent, ['a.txt:ask', 'b.txt:ask']);
  assert.equal(result.alerted, null);
});

// askUploadConflict() and hideDialog() on a dialog that records its markup and buttons
function dialog(canOverwrite) {
  const answers = [];
  let html = '';
  let click = null;
  const node = {};
  for (const name of ['data', 'css', 'unbind', 'removeClass', 'keydown'])
    node[name] = () => node;
  node.hasClass = () => false;
  node.html = (value) => { if (value) html = value; return node; };
  node.click = (fn) => { click = fn; return node; };
  node.get = () => ({ focus: () => {} });
  const $ = (target) => (target && target.answer ? { attr: () => target.answer } : node);
  $.map = (items, fn) => items.map(fn);
  const browser = {};
  vm.runInNewContext(read('misc.js'), { browser, $, document: {}, window: {}, _: { htmlData: (v) => v.replace(/</g, '&lt;') } });
  Object.assign(browser, { labels: {}, showDialog: () => {}, hideAlert: () => {} });
  browser.askUploadConflict('<b>.txt', canOverwrite, (answer) => answers.push(answer));
  const press = click;
  return { browser, answers, html, press: (answer) => press.call({ answer }) };
}

test('the dialog offers Cancel, Rename and Overwrite, and escapes the name', () => {
  const { html } = dialog(true);

  assert.deepEqual([...html.matchAll(/data-answer="(\w+)"/g)].map((m) => m[1]), ['cancel', 'rename', 'overwrite']);
  assert.match(html, /&lt;b>\.txt/);
});

test('Overwrite is not offered for a file the user may not replace', () => {
  assert.doesNotMatch(dialog(false).html, /overwrite/i);
});

test('a button answers once', () => {
  const d = dialog(true);
  d.press('overwrite');
  d.browser.hideDialog();

  assert.deepEqual(d.answers, ['overwrite']);
});

test('closing the dialog any other way is Cancel, so the queue never hangs', () => {
  const d = dialog(true);
  d.browser.hideDialog();

  assert.deepEqual(d.answers, ['cancel']);
});
