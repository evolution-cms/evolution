const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const test = require('node:test');

const source = fs.readFileSync(path.join(__dirname, '../../manager/media/style/default/js/evo.js'), 'utf8');
const toggle = source.match(/toggleTheme: (function \(\) \{[\s\S]*?\n            \}),/)[1];

function page() {
    const element = () => ({
        classList: {
            names: new Set(['light', 'existing']),
            add(name) { this.names.add(name); },
            remove(name) { this.names.delete(name); }
        }
    });
    return { documentElement: element(), body: element() };
}

for (const count of [3, 7]) {
    test('theme toggle updates Manager and all ' + count + ' tab frames', () => {
        const tabs = Array.from({ length: count }, page);
        const d = page();
        d.querySelector = () => null;
        d.querySelectorAll = () => tabs.map(contentDocument => ({ contentDocument }));
        const context = vm.createContext({
            d, w: { main: {} }, localStorage: { EVO_themeMode: '2' },
            evo: { thememodes: ['', 'lightness', 'light', 'dark', 'darkness'], themeColors: {} }
        });

        // Bound execution in case a nested loop resets the frame index.
        for (const theme of ['dark', 'darkness', 'lightness', 'light']) {
            vm.runInContext('(' + toggle + ')()', context, { timeout: 1000 });
            for (const doc of [d, ...tabs]) {
                for (const element of [doc.documentElement, doc.body]) {
                    assert.deepEqual([...element.classList.names], ['existing', theme]);
                }
            }
        }
    });
}
