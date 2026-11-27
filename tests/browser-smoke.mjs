/** Local browser smoke test using Chrome DevTools Protocol; Node 22+ is sufficient. */
import assert from 'node:assert/strict';
import { writeFile, mkdir } from 'node:fs/promises';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const root = path.dirname(fileURLToPath(import.meta.url));
const origin = process.env.FOODSHARE_TEST_URL || 'http://127.0.0.1:8088';
const debuggerOrigin = process.env.FOODSHARE_CDP_URL || 'http://127.0.0.1:9222';
const screenshotsOnly = process.argv.includes('--screenshots-only');
const target = await fetch(`${debuggerOrigin}/json/new?about:blank`, { method: 'PUT' }).then((response) => response.json());
const socket = new WebSocket(target.webSocketDebuggerUrl);
await new Promise((resolve, reject) => {
    socket.addEventListener('open', resolve, { once: true });
    socket.addEventListener('error', reject, { once: true });
});
let sequence = 0;
const pending = new Map();
const listeners = new Map();
const errors = [];
const checks = [];
socket.addEventListener('message', ({ data }) => {
    const message = JSON.parse(String(data));
    if (message.id) {
        const item = pending.get(message.id);
        if (!item) return;
        pending.delete(message.id);
        clearTimeout(item.timer);
        if (message.error) item.reject(new Error(message.error.message));
        else item.resolve(message.result);
    }
    if (message.method === 'Runtime.exceptionThrown') errors.push(message.params.exceptionDetails.text + ': ' + (message.params.exceptionDetails.exception?.description || ''));
    for (const listener of listeners.get(message.method) || []) listener(message.params);
});
function command(method, params = {}) {
    return new Promise((resolve, reject) => {
        const id = ++sequence;
        const timer = setTimeout(() => { pending.delete(id); reject(new Error(`CDP timeout: ${method}`)); }, 20000);
        pending.set(id, { resolve, reject, timer });
        socket.send(JSON.stringify({ id, method, params }));
    });
}
function eventOnce(method) {
    return new Promise((resolve, reject) => {
        const listener = (params) => { clearTimeout(timer); listeners.get(method).delete(listener); resolve(params); };
        const timer = setTimeout(() => { listeners.get(method).delete(listener); reject(new Error(`Browser event timeout: ${method}`)); }, 20000);
        if (!listeners.has(method)) listeners.set(method, new Set());
        listeners.get(method).add(listener);
    });
}
async function evaluate(expression) {
    const value = await command('Runtime.evaluate', { expression, returnByValue: true, awaitPromise: true });
    if (value.exceptionDetails) throw new Error(value.exceptionDetails.exception?.description || value.exceptionDetails.text);
    return value.result.value;
}
async function navigate(route = '/offres.php') {
    const loaded = eventOnce('Page.loadEventFired');
    await command('Page.navigate', { url: `${origin}${route}` });
    await loaded;
}
async function click(selector) {
    await evaluate(`document.querySelector(${JSON.stringify(selector)}).click()`);
}
async function search(query = '', city = '') {
    await evaluate(`(() => {const form=document.querySelector('#search-form');form.elements.q.value=${JSON.stringify(query)};form.elements.city.value=${JSON.stringify(city)};form.dispatchEvent(new Event('submit',{bubbles:true,cancelable:true}));})()`);
}
async function reset() { await click('#reset-filters'); }
async function count() { return Number(await evaluate(`document.querySelector('#offer-count').textContent`)); }
async function screenshot(name) {
    if (process.env.FOODSHARE_SKIP_SCREENSHOTS === '1') return;
    await evaluate(`Promise.all([...document.images].map(image=>image.complete||image.loading==='lazy'?Promise.resolve():new Promise(resolve=>{image.addEventListener('load',resolve,{once:true});image.addEventListener('error',resolve,{once:true})})))`);
    const result = await command('Page.captureScreenshot', { format: 'png', captureBeyondViewport: false });
    await writeFile(path.join(root, 'screenshots', name), Buffer.from(result.data, 'base64'));
}
async function viewport(width, height) {
    await command('Emulation.setDeviceMetricsOverride', { width, height, deviceScaleFactor: 1, mobile: false });
    await evaluate('new Promise(resolve=>requestAnimationFrame(()=>requestAnimationFrame(resolve)))');
}
function pass(label) { checks.push(label); console.log(`PASS ${label}`); }

try {
    await Promise.all([command('Page.enable'), command('Runtime.enable'), command('Network.enable')]);
    await command('Emulation.setDeviceMetricsOverride', { width: 1408, height: 1056, deviceScaleFactor: 1, mobile: false });
    await navigate();
    if (screenshotsOnly) {
        const about = await evaluate(`(() => {const rect=document.querySelector('.about-strip').getBoundingClientRect();return {top:rect.top+scrollY,bottom:rect.bottom+scrollY,height:rect.height}})()`);
        console.log(`Final desktop about strip: ${JSON.stringify(about)}`);
        await screenshot('desktop-1408.png');
        await click('.offer-title button');
        await screenshot('dialog-desktop.png');
        await click('[data-close-dialog]');
        await viewport(390,844);
        await screenshot('mobile-390.png');
        console.log('Final desktop, mobile and dialog screenshots captured.');
    } else {
    assert.equal(await count(), 24);
    assert.equal(await evaluate(`document.querySelectorAll('#offers-grid .offer-card').length`), 6);
    assert.equal(await evaluate(`document.querySelector('.offer-title button').textContent`), 'Panier de légumes variés');
    assert.equal(await evaluate(`document.querySelector('.offer-time').textContent.match(/Aujourd/g)?.length`), 1);
    pass('24 demonstration offers, six cards, initial order and pickup labels');

    await search('ECULLY');
    assert.ok(await count() > 0);
    assert.equal(await evaluate(`[...document.querySelectorAll('.offer-location')].every(el=>FoodShare.normalize(el.textContent).includes('ecully'))`), true);
    await search('legumes');
    assert.ok(await count() > 0);
    await search('boulangerie');
    assert.ok(await count() > 0);
    await search('', '69100');
    assert.ok(await count() > 0);
    assert.equal(await evaluate(`[...document.querySelectorAll('.offer-location')].every(el=>el.textContent.includes('69100'))`), true);
    pass('Case and accent insensitive search, category keywords and postal code');

    await reset();
    await evaluate(`(() => {const form=document.querySelector('#filters-form');form.querySelector('[name="category"][value="fruits-legumes"]').checked=true;form.querySelector('[name="provider[]"][value="commerce"]').checked=true;form.dispatchEvent(new Event('change',{bubbles:true}));})()`);
    await search('', 'Lyon');
    const expectedCombined = await evaluate(`FoodShare.offers.filter(offer=>offer.category_slug==='fruits-legumes'&&offer.provider_type==='commerce'&&FoodShare.normalize(offer.city).includes('lyon')).length`);
    assert.equal(await count(), expectedCombined);
    await reset();
    assert.equal(await count(), 24);
    assert.equal(await evaluate(`document.querySelector('[name="availability[]"][value="today"]').checked`), true);
    assert.equal(await evaluate(`document.querySelector('#availability-hint').hidden`), false);
    await evaluate(`(() => {const form=document.querySelector('#filters-form');const today=form.querySelector('[value="today"]');const tomorrow=form.querySelector('[value="tomorrow"]');today.checked=false;tomorrow.checked=true;tomorrow.dispatchEvent(new Event('change',{bubbles:true}));})()`);
    assert.ok(await count() > 0);
    assert.equal(await evaluate(`[...document.querySelectorAll('.offer-time')].every(el=>el.textContent.startsWith('Demain'))`), true);
    await reset();
    pass('Combined category, provider, city and availability filters; reset restored');

    await search('aucune-offre-existante-xyz');
    assert.equal(await count(), 0);
    assert.equal(await evaluate(`Boolean(document.querySelector('.empty-state'))`), true);
    await click('.empty-state button');
    assert.equal(await count(), 24);
    pass('Empty search state and its reset action');

    await click('#pagination button[aria-label="Page 2"]');
    assert.equal(await evaluate(`document.querySelector('#pagination [aria-current="page"]').textContent`), '2');
    assert.notEqual(await evaluate(`document.querySelector('.offer-title button').textContent`), 'Panier de légumes variés');
    await reset();
    await evaluate(`(() => {const select=document.querySelector('#sort-offers');select.value='price_asc';select.dispatchEvent(new Event('change',{bubbles:true}));})()`);
    const firstPrice = await evaluate(`FoodShare.offers.find(o=>String(o.id)===document.querySelector('.offer-card').dataset.offerId).price`);
    const minimumPrice = await evaluate(`Math.min(...FoodShare.offers.map(o=>Number(o.price)))`);
    assert.equal(Number(firstPrice), Number(minimumPrice));
    await evaluate(`(() => {const select=document.querySelector('#sort-offers');select.value='oldest';select.dispatchEvent(new Event('change',{bubbles:true}));})()`);
    assert.notEqual(await evaluate(`document.querySelector('.offer-title button').textContent`), 'Panier de légumes variés');
    await reset();
    await command('Browser.grantPermissions', { origin, permissions: ['geolocation'] });
    await command('Emulation.setGeolocationOverride', { latitude: 45.764, longitude: 4.8357, accuracy: 10 });
    await evaluate(`(() => {const select=document.querySelector('#sort-offers');select.value='distance';select.dispatchEvent(new Event('change',{bubbles:true}));})()`);
    assert.equal(await evaluate(`new Promise(resolve=>{const start=Date.now();const poll=()=>{if(document.querySelector('#toast').textContent.includes('triées selon votre position'))resolve(true);else if(Date.now()-start>5000)resolve(false);else setTimeout(poll,50)};poll()})`), true);
    await reset();
    pass('Pagination, ascending price, oldest and geolocation sorting');

    const favoriteId = await evaluate(`document.querySelector('.favorite-button').dataset.favoriteId`);
    if (await evaluate(`FoodShare.favorites.has(${JSON.stringify(favoriteId)})`)) await click(`.favorite-button[data-favorite-id="${favoriteId}"]`);
    await click(`.favorite-button[data-favorite-id="${favoriteId}"]`);
    assert.equal(await evaluate(`document.querySelector('.favorite-button').getAttribute('aria-pressed')`), 'true');
    assert.equal(await evaluate(`document.querySelector('#offer-dialog').open`), false);
    await navigate();
    assert.equal(await evaluate(`document.querySelector('.favorite-button').getAttribute('aria-pressed')`), 'true');
    await click('.offer-title button');
    assert.equal(await evaluate(`document.querySelector('#offer-dialog').open`), true);
    assert.equal(await evaluate(`document.querySelectorAll('#offer-dialog a[href$="/connexion.php"], #offer-dialog a[href$="/inscription.php"]').length`), 2);
    assert.equal(await evaluate(`Boolean(document.querySelector('#offer-dialog form[action$="/actions/reserver.php"]'))`), false);
    await screenshot('dialog-desktop.png');
    await click('[data-close-dialog]');
    await click(`.favorite-button[data-favorite-id="${favoriteId}"]`);
    await navigate();
    pass('Visitor favorites persist across reload; hearts do not open detail; guest ordering is gated');

    await reset();
    for (const [width, height] of [[1408,1056],[1024,900],[768,1024],[390,844],[320,740]]) {
        await viewport(width, height);
        const dimensions = await evaluate(`({ viewport:innerWidth, scroll:document.documentElement.scrollWidth, body:document.body.scrollWidth })`);
        assert.ok(dimensions.scroll <= width + 1 && dimensions.body <= width + 1, `Horizontal overflow at ${width}: ${JSON.stringify(dimensions)}`);
        if (width === 1408) {
            const about = await evaluate(`(() => {const bounds=document.querySelector('.about-strip').getBoundingClientRect();return {top:bounds.top+scrollY,bottom:bounds.bottom+scrollY,height:bounds.height}})()`);
            console.log(`Desktop about strip: top=${Math.round(about.top)}, bottom=${Math.round(about.bottom)}`);
            await screenshot('desktop-1408.png');
        }
        if (width === 390) await screenshot('mobile-390.png');
    }
    await viewport(390, 844);
    await click('#menu-toggle');
    assert.equal(await evaluate(`document.querySelector('#menu-toggle').getAttribute('aria-expanded')`), 'true');
    assert.equal(await evaluate(`getComputedStyle(document.querySelector('#main-nav')).display !== 'none'`), true);
    await click('#menu-toggle');
    await click('#filters-toggle');
    assert.equal(await evaluate(`getComputedStyle(document.querySelector('#filters-panel')).display !== 'none'`), true);
    await click('#filters-toggle');
    pass('No overflow at 1408, 1024, 768, 390 and 320px; mobile menu and filters operate');

    for (const route of ['/connexion.php','/inscription.php','/a-propos.php','/comment-ca-marche.php']) {
        assert.equal((await fetch(`${origin}${route}`)).status, 200, `Navigation HTTP status for ${route}`);
        for (const [width,height] of [[1408,1056],[390,844]]) {
            await viewport(width, height);
            await navigate(route);
            assert.ok(await evaluate(`Boolean(document.querySelector('h1')?.textContent.trim())`), `Missing heading for ${route}`);
            const dimensions = await evaluate(`({scroll:document.documentElement.scrollWidth,body:document.body.scrollWidth})`);
            assert.ok(dimensions.scroll<=width+1&&dimensions.body<=width+1, `Overflow for ${route} at ${width}: ${JSON.stringify(dimensions)}`);
        }
    }
    pass('Authentication and information pages load without overflow at desktop and mobile widths');

    assert.deepEqual(errors, []);
    pass('No uncaught JavaScript exceptions');
    await mkdir(path.join(root, 'screenshots'), { recursive: true });
    await writeFile(path.join(root, 'browser-report.json'), JSON.stringify({ origin, checks, javascriptErrors: errors }, null, 2));
    console.log(`All ${checks.length} browser checks passed.`);
    }
} catch (error) {
    await writeFile(path.join(root, 'browser-report.json'), JSON.stringify({ origin, checks, javascriptErrors: errors, failure: error.message }, null, 2));
    console.error(error.message);
    process.exitCode = 1;
} finally {
    socket.close();
    await fetch(`${debuggerOrigin}/json/close/${target.id}`).catch(() => {});
}
