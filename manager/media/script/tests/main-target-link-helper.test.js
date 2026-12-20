const test = require('node:test');
const assert = require('node:assert/strict');
const helper = require('../main-target-link-helper');

test('getMainTargetLink returns the anchor when the click is active and targets main', () => {
    const anchor = { tagName: 'A', target: 'main' };
    const event = {
        defaultPrevented: false,
        button: 0,
        target: anchor
    };

    assert.equal(helper.getMainTargetLink(event), anchor);
});

test('getMainTargetLink ignores clicks already cancelled by inline confirm handlers', () => {
    const anchor = { tagName: 'A', target: 'main' };
    const event = {
        defaultPrevented: true,
        button: 0,
        target: anchor
    };

    assert.equal(helper.getMainTargetLink(event), null);
});

test('getMainTargetLink supports icon clicks inside a main-target anchor', () => {
    const anchor = { tagName: 'A', target: 'main' };
    const icon = { tagName: 'I', parentNode: anchor };
    const event = {
        defaultPrevented: false,
        button: 0,
        target: icon
    };

    assert.equal(helper.getMainTargetLink(event), anchor);
});

test('getMainTargetLink resolves bold text nested inside an element description', () => {
    const anchor = { tagName: 'A', target: 'main' };
    const description = { tagName: 'SPAN', parentNode: anchor };
    const bold = { tagName: 'B', parentNode: description };

    assert.equal(helper.getMainTargetLink({ button: 0, target: bold }), anchor);
});

test('getMainTargetLink resolves nested text nodes', () => {
    const anchor = { tagName: 'A', target: 'main' };
    const bold = { tagName: 'B', parentNode: { tagName: 'SPAN', parentNode: anchor } };
    const text = { nodeType: 3, parentNode: bold };

    assert.equal(helper.getMainTargetLink({ button: 0, target: text }), anchor);
});

test('getMainTargetLink resolves paths inside nested SVG icons', () => {
    const anchor = { tagName: 'A', target: 'main' };
    const svg = { tagName: 'svg', parentNode: { tagName: 'SPAN', parentNode: anchor } };
    const path = { tagName: 'path', parentNode: svg };

    assert.equal(helper.getMainTargetLink({ button: 0, target: path }), anchor);
});

test('getMainTargetLink stops at the nearest anchor even when its target differs', () => {
    const outer = { tagName: 'A', target: 'main' };
    const inner = { tagName: 'A', target: '_blank', parentNode: outer };
    const text = { tagName: 'B', parentNode: { tagName: 'SPAN', parentNode: inner } };

    assert.equal(helper.getMainTargetLink({ button: 0, target: text }), null);
});

test('getMainTargetLink ignores clicks without an anchor ancestor', () => {
    const document = { nodeType: 9, parentNode: null };
    const text = { tagName: 'B', parentNode: { tagName: 'DIV', parentNode: document } };

    assert.equal(helper.getMainTargetLink({ button: 0, target: text }), null);
});

test('getMainTargetLink preserves cancellation for nested clicks', () => {
    const anchor = { tagName: 'A', target: 'main' };
    const text = { tagName: 'B', parentNode: { tagName: 'SPAN', parentNode: anchor } };

    assert.equal(helper.getMainTargetLink({ defaultPrevented: true, button: 0, target: text }), null);
});

for (const button of [1, 2]) {
    test(`getMainTargetLink ignores nested clicks from mouse button ${button}`, () => {
        const anchor = { tagName: 'A', target: 'main' };
        const text = { tagName: 'B', parentNode: { tagName: 'SPAN', parentNode: anchor } };

        assert.equal(helper.getMainTargetLink({ button, target: text }), null);
    });
}

test('getMainTargetLink accepts absent or incomplete events without throwing', () => {
    for (const event of [null, undefined, {}, { button: 0 }]) {
        assert.equal(helper.getMainTargetLink(event), null);
    }
});
