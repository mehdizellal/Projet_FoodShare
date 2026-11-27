/** Local browser smoke test using Chrome DevTools Protocol; Node 22+ is sufficient. */
import assert from 'node:assert/strict';
import { writeFile, mkdir } from 'node:fs/promises';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const root = path.dirname(fileURLToPath(import.meta.url));
const origin = process.env.FOODSHARE_TEST_URL || 'http://127.0.0.1/Projet_FoodShare';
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
try {
 await Promise.all([command('Page.enable'),command('Runtime.enable'),command('Network.enable')]);
 await command('Network.clearBrowserCookies');
 await viewport(1440,1000);
 await navigate('/index.php');
 await evaluate("localStorage.clear()");
 await navigate('/index.php');
 assert.equal(await evaluate("Boolean(document.querySelector('.home-hero'))"),true);
 assert.equal(await evaluate("Boolean(document.getElementById('offers-grid'))"),false);
 assert.equal(await evaluate("document.querySelector('.main-nav [aria-current=page]').textContent"),'Accueil');
 await navigate();
 assert.equal(await count(),24);
 const homeLoaded=eventOnce('Page.loadEventFired');
 await click('.brand');
 await homeLoaded;
 assert.equal(await evaluate('location.pathname.endsWith("/index.php")'),true);
 pass('Home and catalogue are distinct; logo and active navigation work');
 await navigate();
 await search('legumes','Lyon');
 assert.ok(await count()>0);
 await reset();
 await evaluate(`(()=>{const radio=document.querySelector('[name=category][value=boulangerie]');radio.checked=true;radio.dispatchEvent(new Event('change',{bubbles:true}));})()`);
 assert.ok(await count()>0);
 assert.equal(await evaluate("document.querySelectorAll('.offer-card .category-badge:not(.boulangerie)').length"),0);
 await reset();
 await search('xyz-does-not-exist');
 assert.equal(await count(),0);
 await click('.empty-state button');
 assert.equal(await count(),24);
 await click('#pagination button[aria-label="Page 2"]');
 assert.equal(await evaluate("document.querySelector('#pagination [aria-current=page]').textContent"),'2');
 await reset();
 await evaluate("(()=>{const sort=document.getElementById('sort-offers');sort.value='price_asc';sort.dispatchEvent(new Event('change',{bubbles:true}));})()");
 assert.equal(await evaluate("Number(FoodShare.offers.find(o=>String(o.id)===document.querySelector('.offer-card').dataset.offerId).price)"),0);
 await reset();
 await command('Browser.grantPermissions',{origin:new URL(origin).origin,permissions:['geolocation']});
 await command('Emulation.setGeolocationOverride',{latitude:45.764,longitude:4.8357,accuracy:10});
 await evaluate("(()=>{const sort=document.getElementById('sort-offers');sort.value='distance';sort.dispatchEvent(new Event('change',{bubbles:true}));})()");
 assert.equal(await evaluate(`new Promise(resolve=>{const start=Date.now();const poll=()=>{if(document.querySelector('#toast').textContent.includes('triées selon votre position'))resolve(true);else if(Date.now()-start>5000)resolve(false);else setTimeout(poll,50)};poll()})`),true);
 await reset();
 pass('Search, category/city filters, empty state, pagination, price and geolocation sorting');
 const id=await evaluate("document.querySelector('.favorite-button').dataset.favoriteId");
 await click('.favorite-button');
 await click('#favorites-only');
 assert.equal(await count(),1);
 await navigate();
 await click('#favorites-only');
 assert.equal(await count(),1);
 await click('.favorite-button');
 assert.equal(await count(),0);
 await reset();
 await click('.offer-title button');
 assert.equal(await evaluate("document.getElementById('offer-dialog').open"),true);
 assert.equal(await evaluate("document.querySelectorAll('#offer-dialog .detail-actions a').length"),2);
 assert.equal(await evaluate("Boolean(document.querySelector('#offer-dialog form'))"),false);
 assert.equal(await evaluate("document.querySelector('#offer-dialog .continue-explore').textContent"),'Continuer à explorer les offres');
 await click('#offer-dialog .continue-explore');
 assert.equal(await evaluate("document.getElementById('offer-dialog').open"),false);
 const statuses=await evaluate(`(async()=>{const body=new FormData();body.set('csrf_token',FoodShare.session.csrf);body.set('offre_id','1');body.set('quantite','1');const guest=await fetch(FoodShare.url('actions/reserver.php'),{method:'POST',body,headers:{Accept:'application/json'}});body.set('csrf_token','bad');const csrf=await fetch(FoodShare.url('actions/reserver.php'),{method:'POST',body,headers:{Accept:'application/json'}});return [guest.status,csrf.status]})()`);
 assert.deepEqual(statuses,[401,403]);
 pass('Visitor favourites persist and filter; guest modal and server-side reservation/CSRF restrictions');
 await click('#theme-toggle');
 assert.equal(await evaluate("document.documentElement.dataset.theme"),'dark');
 await navigate('/a-propos.php');
 assert.equal(await evaluate("document.documentElement.dataset.theme"),'dark');
 await screenshot('public-about-dark.png');
 await changeLanguage('en');
 assert.equal(await evaluate("document.querySelector('.main-nav a').textContent"),'Home');
 await navigate('/offres.php');
 assert.equal(await evaluate("document.querySelector('.offer-title button').textContent"),'Panier de légumes variés');
 assert.equal(await evaluate("document.querySelector('.category-badge').textContent"),'Fruit & vegetables');
 await changeLanguage('ar');
 assert.equal(await evaluate("document.documentElement.dir"),'rtl');
 assert.equal(await evaluate("document.querySelector('.main-nav a').textContent"),'الرئيسية');
 await navigate('/index.php');
 assert.equal(await evaluate("document.documentElement.lang"),'ar');
 await screenshot('public-home-ar-dark.png');
 pass('Language and theme persist across routes; Arabic RTL; user content remains unchanged');
 await navigate('/comment-ca-marche.php');
 assert.equal(await evaluate("document.querySelectorAll('.guide-step').length"),5);
 assert.equal(await evaluate("document.querySelectorAll('#faq details').length"),18);
 for(const lang of ['fr','en','ar']){
  await changeLanguage(lang);
  const matched=await evaluate(`(()=>{const faq=FoodShare.readJSON('faq-data',[]);return faq.every(item=>FoodShare.matchFAQ(FoodShare.t(item.question))?.id===item.id)})()`);
  assert.equal(matched,true,'FAQ matching in '+lang);
  await click('[data-open-chat]');
  await evaluate(`(()=>{const input=document.getElementById('chat-input');input.value=FoodShare.t('Comment annuler une réservation ?');document.getElementById('chat-form').requestSubmit();})()`);
  assert.ok(await evaluate("document.querySelectorAll('.chat-bubble').length")>=3);
  const faqAnswer=await evaluate("FoodShare.t(FoodShare.readJSON('faq-data',[]).find(x=>x.id==='cancel').answer)");
  assert.ok(await evaluate("document.getElementById('chat-messages').textContent").then(text=>text.includes(faqAnswer)));
  await evaluate("(()=>{document.getElementById('chat-input').value='xyzabc000';document.getElementById('chat-form').requestSubmit();})()");
  assert.ok(await evaluate("document.getElementById('chat-messages').textContent").then(text=>text.includes(lang==='fr'?'Je n’ai pas reconnu':lang==='en'?'I did not recognise':'لم أتعرف')));
  await click('#chat-close');
 }
 pass('All 18 FAQ intents match in three languages; chatbot, links and fallback work');
 const routes=['/index.php','/offres.php','/a-propos.php','/comment-ca-marche.php','/connexion.php','/inscription.php','/contact.php','/conditions.php','/confidentialite.php','/sources.php','/status.php','/equipe.php'];
 for(const lang of ['fr','en','ar']){
  await changeLanguage(lang);
  for(const route of routes){
   for(const width of [360,1440]){
    await viewport(width,1000);
    await navigate(route);
    assert.equal(await evaluate("document.documentElement.lang"),lang);
    assert.ok(await evaluate("Boolean(document.querySelector('h1')?.textContent.trim())"),'Heading '+route);
    const size=await evaluate("({scroll:document.documentElement.scrollWidth,body:document.body.scrollWidth})");
    assert.ok(size.scroll<=width+1&&size.body<=width+1,'Overflow '+route+' '+lang+' '+width+' '+JSON.stringify(size));
   }
  }
 }
 pass('12 public pages in FR/EN/AR at 360px and 1440px: 72 responsive checks');
 for(const width of [390,768,1280,1600]){
  await viewport(width,1000);await navigate('/offres.php');
  assert.ok(await evaluate("document.documentElement.scrollWidth<=innerWidth+1"),'Additional width '+width);
 }
 await viewport(360,800);
 await navigate('/offres.php');
 await click('#menu-toggle');
 assert.equal(await evaluate("document.getElementById('menu-toggle').getAttribute('aria-expanded')"),'true');
 assert.equal(await evaluate("getComputedStyle(document.getElementById('main-nav')).display"),'flex');
 await click('#menu-toggle');
 await click('#filters-toggle');
 assert.equal(await evaluate("getComputedStyle(document.getElementById('filters-panel')).display"),'block');
 await click('#filters-toggle');
 await screenshot('public-offers-ar-mobile.png');
 await changeLanguage('fr');
 await navigate('/inscription.php');
 await evaluate("document.getElementById('password').value='FoodShare!2026';document.getElementById('password').dispatchEvent(new Event('input',{bubbles:true}))");
 assert.equal(await evaluate("Number(document.getElementById('password-meter').value)"),4);
 await click('[data-password-toggle=password]');
 assert.equal(await evaluate("document.getElementById('password').type"),'text');
 await evaluate("document.getElementById('password_confirmation').value='different';document.getElementById('password_confirmation').dispatchEvent(new Event('input',{bubbles:true}))");
 assert.ok(await evaluate("document.getElementById('password_confirmation').validationMessage.length")>0);
 await evaluate("document.getElementById('role').value='offreur';document.getElementById('role').dispatchEvent(new Event('change',{bubbles:true}))");
 assert.equal(await evaluate("document.getElementById('provider-type-field').hidden"),false);
 assert.equal(await evaluate("[...document.getElementById('role').options].some(x=>/admin|moder/i.test(x.value))"),false);
 await navigate('/contact.php');
 assert.equal(await evaluate("document.querySelector('.contact-form button[type=submit]').disabled"),true);
 pass('Additional breakpoints, mobile menu/filters, password strength/visibility/matching, public roles and unconfigured contact');
 await click('#theme-toggle');
 assert.equal(await evaluate("document.documentElement.dataset.theme"),'light');
 await viewport(1440,1000);await navigate('/index.php');
 assert.equal(await evaluate("document.documentElement.dataset.theme"),'light');
 await screenshot('public-home-fr-desktop.png');
 await navigate('/connexion.php');await screenshot('public-login-fr-desktop.png');
 // Check all internal navigation links available from the footer.
 const links=await evaluate("[...new Set([...document.querySelectorAll('a[href]')].map(a=>a.href).filter(x=>x.startsWith(location.origin)&&!x.includes('#')))]");
 for(const link of links){const response=await fetch(link,{redirect:'manual'});assert.ok([200,303].includes(response.status),'Broken link '+link+' '+response.status);}
 for(const route of ['/includes/translations.json','/config/team.php','/database/foodshare.sql']){
  assert.equal((await fetch(origin+route)).status,403,'Protected '+route);
 }
 pass('Internal navigation links work; configuration, translations and SQL remain protected');
 assert.deepEqual(errors,[]);
 pass('No uncaught JavaScript exceptions');
 await writeFile(path.join(root,'public-report.json'),JSON.stringify({origin,checks,javascriptErrors:errors,completed:new Date().toISOString()},null,2));
 console.log('All '+checks.length+' interface test groups passed.');
}catch(error){
 await writeFile(path.join(root,'public-report.json'),JSON.stringify({origin,checks,javascriptErrors:errors,failure:error.message},null,2));
 console.error(error.stack);process.exitCode=1;
}finally{socket.close();await fetch(debuggerOrigin+'/json/close/'+target.id).catch(()=>{});}
