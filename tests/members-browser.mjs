/** Local browser smoke test using Chrome DevTools Protocol; Node 22+ is sufficient. */
import assert from 'node:assert/strict';
import { writeFile, mkdir, readFile } from 'node:fs/promises';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const root = path.dirname(fileURLToPath(import.meta.url));
const origin = process.env.FOODSHARE_TEST_URL || 'http://127.0.0.1:8089';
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
    await evaluate(`new Promise((resolve,reject)=>{const started=Date.now();const poll=()=>{if(location.href===${JSON.stringify(origin+route)}&&document.readyState==='complete'&&window.FoodShare?.session)resolve(true);else if(Date.now()-started>15000)reject(new Error('Page not ready: '+location.href));else setTimeout(poll,30)};poll()})`);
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

async function changeLanguage(language) {
 const loaded=eventOnce('Page.loadEventFired');
 await evaluate(`(()=>{const select=document.getElementById('language');select.value=${JSON.stringify(language)};select.dispatchEvent(new Event('change',{bubbles:true}));})()`);
 await loaded;
 await evaluate(`new Promise((resolve,reject)=>{const started=Date.now();const poll=()=>{if(document.documentElement.lang===${JSON.stringify(language)}&&document.readyState==='complete')resolve(true);else if(Date.now()-started>15000)reject(new Error('Language not ready: '+document.documentElement.lang+' '+location.href));else setTimeout(poll,30)};poll()})`);
 assert.equal(await evaluate('document.documentElement.lang'),language);
}
const fixture=JSON.parse(await readFile(path.join(root,'runtime','members-results.json'),'utf8'));
const accounts=fixture.fixtures;
async function ready(expression){await evaluate(`new Promise((resolve,reject)=>{const start=Date.now();const poll=()=>{if(${expression})resolve(true);else if(Date.now()-start>15000)reject(Error('Condition timed out'));else setTimeout(poll,50)};poll()})`);}
async function login(email,home){
 await command('Network.clearBrowserCookies');
 await navigate('/connexion.php');
 await evaluate(`(async()=>{const form=document.querySelector('.auth-form');form.elements.email.value=${JSON.stringify(email)};form.elements.password.value=${JSON.stringify(email===accounts.beneficiary?(accounts.beneficiary_password||accounts.password):accounts.password)};const r=await fetch(form.action,{method:'POST',body:new FormData(form)});if(!r.ok)throw Error('Login failed')})()`);
 await navigate(home);
}
try{
 await Promise.all([command('Page.enable'),command('Runtime.enable'),command('Network.enable')]);
 await command('Network.clearBrowserCookies');await command('Network.clearBrowserCache');await command('Network.setCacheDisabled',{cacheDisabled:true});await viewport(1440,1000);
 await navigate('/index.php');await evaluate('localStorage.clear()');await navigate('/index.php');assert.equal(await evaluate("Boolean(document.querySelector('.home-hero'))"),true);pass('Accueil et identité visuelle conservés');
 await navigate('/offres.php');await search(accounts.prefix);
 await ready("document.querySelector('#offers-grid').getAttribute('aria-busy')==='false' && document.querySelectorAll('.offer-card').length>=1");
 assert.equal(await evaluate("window.FoodShare.offers.every(o=>o.price===0)"),true);
 pass('Catalogue MySQL, recherche SQL et dons gratuits');
 await click('.offer-card [data-favorite-id]');assert.equal(await evaluate("JSON.parse(localStorage.getItem('foodshare:favorites')).length>0"),true);
 await click('.offer-card .offer-lock');assert.equal(await evaluate("document.querySelector('#offer-dialog').open"),true);
 assert.equal(await evaluate("document.querySelectorAll('#offer-dialog a[href*=connexion],#offer-dialog a[href*=inscription]').length>=2"),true);
 pass('Favoris visiteurs et invitation à se connecter dans le détail');
 await click('[data-close-dialog]');
 await viewport(390,844);assert.equal(await evaluate('document.documentElement.scrollWidth<=innerWidth+1'),true);await screenshot('members-catalogue-mobile.png');
 pass('Catalogue mobile sans débordement horizontal');
 await viewport(1440,1000);await login(accounts.beneficiary,'/beneficiaire.php');
 assert.equal(await evaluate("document.querySelectorAll('.main-nav a').length"),6);
 await ready("document.querySelectorAll('.leaflet-container').length===1");
 assert.equal(await evaluate("document.querySelector('.workspace section h2').textContent"),'Mes favoris');
 pass('Tableau de bord bénéficiaire : favoris prioritaires et carte Leaflet');
 await screenshot('members-beneficiary-desktop.png');
 await click('[data-sync-favorites]');
 await ready("document.readyState==='complete' && document.querySelector('[data-sync-favorites]') && !document.querySelector('[data-sync-favorites]').disabled");
 await navigate('/favoris.php');assert.equal(await evaluate("document.querySelectorAll('.offer-card').length>=1"),true);
 pass('Import des favoris et favoris persistants');
 await navigate('/commandes.php');assert.equal(await evaluate("document.querySelectorAll('.reservation-card').length>=1"),true);
 assert.equal(await evaluate("document.querySelector('.workspace').textContent.includes('recuperee')"),true);
 pass('Historique du retrait et avis disponibles');
 await login(accounts.donor,'/donneur.php');
 await ready("window.Chart && Object.keys(Chart.instances).length===5");
 assert.equal(await evaluate("document.querySelectorAll('.stat-card').length"),12);
 pass('Donneur : douze indicateurs et cinq graphiques Chart.js');
 await screenshot('members-donor-desktop.png');
 await viewport(390,844);assert.equal(await evaluate('document.documentElement.scrollWidth<=innerWidth+1'),true);
 await screenshot('members-donor-mobile.png');pass('Tableau de bord donneur mobile sans débordement');
 await navigate('/profil-donneur.php');await ready("document.querySelectorAll('.leaflet-container').length===1");
 assert.equal(await evaluate("document.getElementById('latitude').value"),'45.760000');
 pass('Carte de configuration du profil avec GPS enregistré');
 await navigate('/annonce.php');assert.equal(await evaluate("Boolean(document.querySelector('[name=conformite][required]'))"),true);
 pass('Formulaire complet de publication avec conformité obligatoire');
 await viewport(1440,1000);await navigate('/donneur.php');await click('#theme-toggle');
 assert.equal(await evaluate('document.documentElement.dataset.theme'),'dark');await screenshot('members-donor-dark.png');
 pass('Mode sombre dans le nouvel espace');
 await changeLanguage('ar');assert.equal(await evaluate('document.documentElement.dir'),'rtl');
 assert.equal(await evaluate('document.documentElement.scrollWidth<=innerWidth+1'),true);
 pass('Sélection arabe et direction RTL conservées');
 assert.deepEqual(errors,[]);
 await writeFile(path.join(root,'runtime','browser-members-results.json'),JSON.stringify({date:new Date().toISOString(),checks,errors},null,2));
 console.log(checks.length+' contrôles navigateur réussis.');
}catch(error){console.error('Browser errors:',errors);console.error(await evaluate('JSON.stringify({url:location.href,L:typeof L,maps:document.querySelectorAll(".leaflet-container").length,resources:performance.getEntriesByType("resource").filter(r=>r.name.includes("leaflet")).map(r=>({name:r.name,status:r.responseStatus}))})'));await screenshot('members-failure.png');throw error;}finally{socket.close();}
