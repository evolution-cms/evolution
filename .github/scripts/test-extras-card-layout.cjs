#!/usr/bin/env node
/* Browser regression for Extras cards (#2792).
 * Run with Node and Playwright installed in a development environment:
 *   node .github/scripts/test-extras-card-layout.cjs
 * Optionally set CHROMIUM_PATH and CHROMIUM_ARGS (JSON array) for an existing Chromium.
 * The fixture uses the real card template and Manager/Extras styles, not a live CMS.
 */
const { chromium } = require('playwright');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const { pathToFileURL } = require('node:url');

const root = path.resolve(process.argv[2] || path.join(__dirname, '../..'));
const template = fs.readFileSync(path.join(root, 'assets/modules/store/template/main.html'), 'utf8')
    .split('<div id="tpl_list">')[1].split('<div id="tpl_cart">')[0].trim().replace(/<\/div>\s*$/, '');
const css = file => pathToFileURL(path.join(root, file)).href;

function card(layout, index, translated) {
    const values = {
        cls: layout === 'list' ? 'liststyle' : '',
        state_class: index === 1 ? 'is-installed has-console-delete' : index === 2 ? 'blocked' : '',
        source_kind: index === 1 ? 'console' : 'legacy',
        title: 'Package ' + index,
        type: 'package', deprecated: '0', source_label: index === 1 ? 'COMPOSER' : 'LEGACY',
        dev_badge: index === 1 ? 'DEV' : '', dev_badge_class: index === 1 ? '' : 'hidden',
        title_state_html: index === 1 ? '<span class="store-title-state"><span class="store-version-chip store-version-chip-current">1.2.3</span></span>' : '',
        description: [
            'Short description',
            'A package providing useful integration for Evolution CMS. '.repeat(8),
            'UnbrokenDescription'.repeat(25),
        ][index],
        downloads: index === 1 ? '123456' : '543',
        delete_hidden_class: index === 1 ? '' : 'hidden',
        install_hidden_class: index === 2 ? 'hidden' : '', version_hidden_class: index === 2 ? 'hidden' : '',
        version: '1.2.3',
    };
    const labels = {
        more: translated ? 'Ausführliche Paketdokumentation öffnen' : 'readme',
        install: translated ? 'Installationsvorgang starten' : 'install',
        delete: 'Delete', installed2: 'Installed',
    };
    let html = template.replace(/%(\w+)%/g, (_, key) => values[key] || '')
        .replace(/\[\+(\w+)\+\]/g, (_, key) => labels[key] || '');
    if (layout === 'list') html = html.replace('col-sm-4', 'col-sm-12');
    return html.replace('<span class="store-select-display"></span><select name="link"></select>',
        '<span class="store-select-display">1.2.3</span><select name="link"><option>1.2.3</option><option>2.0.0</option></select>');
}

async function main() {
    const temp = fs.mkdtempSync(path.join(os.tmpdir(), 'evo-extras-layout-'));
    const fixture = path.join(temp, 'index.html');
    const browser = await chromium.launch({
        executablePath: process.env.CHROMIUM_PATH || undefined,
        args: JSON.parse(process.env.CHROMIUM_ARGS || '[]'),
    });
    try {
        const page = await browser.newPage();
        let cases = 0;
        const failures = [];
        for (const theme of ['', 'darkness']) {
            for (const layout of ['grid', 'list']) {
                for (const sidebar of [true, false]) {
                    for (const width of [320, 575, 576, 577, 768, 980, 1280, 1600]) {
                        for (const translated of [false, true]) {
                            fs.writeFileSync(fixture, `<!doctype html><html><head><meta charset="utf-8">
                                <link rel="stylesheet" href="${css('manager/media/style/default/style.css')}">
                                <link rel="stylesheet" href="${css('assets/modules/store/css/style.css')}"></head>
                                <body class="${theme}"><div class="container-fluid"><div class="row">
                                ${sidebar ? '<div class="col-sm-3"><div class="box">Categories</div></div>' : ''}
                                <div class="extras-list col-sm-${sidebar ? 9 : 12}"><div class="cont2"><div class="item_list row">
                                ${[0, 1, 2].map(index => card(layout, index, translated)).join('')}
                                </div></div></div></div></div></body></html>`);
                            await page.setViewportSize({ width, height: 1000 });
                            await page.goto(pathToFileURL(fixture).href);
                            await page.evaluate(() => document.fonts.ready);
                            const errors = await page.evaluate(() => {
                                const errors = [];
                                const rect = element => element.getBoundingClientRect();
                                const visible = element => {
                                    const style = getComputedStyle(element), r = rect(element);
                                    return style.display !== 'none' && style.visibility !== 'hidden' && r.width > 0 && r.height > 0;
                                };
                                const contained = (a, b) => b.left >= a.left - 1 && b.right <= a.right + 1 && b.top >= a.top - 1 && b.bottom <= a.bottom + 1;
                                const overlaps = (a, b) => a.right > b.left + 0.5 && b.right > a.left + 0.5 && a.bottom > b.top + 0.5 && b.bottom > a.top + 0.5;
                                const cards = [...document.querySelectorAll('.item_content')];
                                if (cards.length !== 3) return ['Fixture did not render three cards'];
                                for (const [index, card] of cards.entries()) {
                                    const description = card.querySelector('.descript');
                                    if (description.scrollWidth > description.clientWidth + 1) errors.push(`${index}: description horizontally overflows`);
                                    const controls = [...card.querySelectorAll('.item-more,.item-delete,.item-downloads,.item-install,.store-version-wrap')].filter(visible);
                                    for (const control of controls) {
                                        if (!contained(rect(card), rect(control))) errors.push(`${index}: outside card: ${control.className}`);
                                        if (overlaps(rect(description), rect(control))) errors.push(`${index}: description overlaps ${control.className}`);
                                    }
                                    for (let i = 0; i < controls.length; i++) {
                                        for (let j = i + 1; j < controls.length; j++) {
                                            if (overlaps(rect(controls[i]), rect(controls[j]))) errors.push(`${index}: controls overlap: ${controls[i].className}, ${controls[j].className}`);
                                        }
                                    }
                                    if (index === 2 && !visible(card.querySelector('.blocked_item'))) errors.push('Blocked overlay is hidden');
                                    if (index === 1 && !visible(card.querySelector('.item-delete'))) errors.push('Installed package delete button is hidden');
                                    if (index === 2 && visible(card.querySelector('.item-install'))) errors.push('Hidden install control is visible');
                                }
                                return errors;
                            });
                            cases++;
                            if (errors.length) failures.push({ theme, layout, sidebar, width, translated, errors });
                        }
                    }
                }
            }
        }
        console.log(JSON.stringify({ cases, failed: failures.length, examples: failures.slice(0, 8) }, null, 2));
        if (failures.length) process.exitCode = 1;
    } finally {
        await browser.close();
        fs.rmSync(temp, { recursive: true, force: true });
    }
}
main().catch(error => { console.error(error); process.exitCode = 2; });
