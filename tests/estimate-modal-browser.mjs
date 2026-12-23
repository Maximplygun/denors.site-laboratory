// Optional real Chromium regression using CDP, without npm dependencies.
// Local test data only. Does not submit an estimate or an order.
import { spawn } from 'node:child_process';
import { mkdir, writeFile } from 'node:fs/promises';
import { resolve } from 'node:path';

const base = process.argv[2] || 'http://127.0.0.1:8117';
if (!/^http:\/\/127\.0\.0\.1:\d+$/.test(base)) throw new Error('Local server only');
const profile = resolve('storage/import', `estimate-browser-${Date.now()}`);
await mkdir(profile, { recursive: true });
const browser = spawn(process.env.CHROME_BINARY || 'C:/Program Files/Google/Chrome/Application/chrome.exe', [
    '--headless=new', '--remote-debugging-port=0', `--user-data-dir=${profile}`, '--no-first-run',
    '--disable-background-networking', '--disable-extensions', '--no-default-browser-check', 'about:blank'
], { windowsHide: true });
let socket, id = 0, checks = 0;
const pending = new Map(), errors = [], mutations = [];
const wait = ms => new Promise(resolve => setTimeout(resolve, ms));
const check = (condition, label) => { if (!condition) throw new Error(`FAIL: ${label}`); checks++; };
try {
    const endpoint = await new Promise((resolve, reject) => {
        let output = '';
        const timer = setTimeout(() => reject(new Error('Browser startup timeout')), 15000);
        browser.on('error', reject);
        browser.stderr.on('data', chunk => {
            output += chunk;
            const found = output.match(/DevTools listening on (ws:\/\/[^\s]+)/);
            if (found) { clearTimeout(timer); resolve(found[1]); }
        });
    });
    const port = new URL(endpoint).port;
    const targets = await (await fetch(`http://127.0.0.1:${port}/json/list`)).json();
    socket = new WebSocket(targets.find(target => target.type === 'page').webSocketDebuggerUrl);
    await new Promise((resolve, reject) => { socket.onopen = resolve; socket.onerror = reject; });
    socket.onmessage = event => {
        const data = JSON.parse(event.data);
        if (data.id) { const call = pending.get(data.id); pending.delete(data.id); data.error ? call.reject(new Error(data.error.message)) : call.resolve(data.result); }
        if (data.method === 'Runtime.exceptionThrown') errors.push(data.params.exceptionDetails.text);
        if (data.method === 'Runtime.consoleAPICalled' && data.params.type === 'error') errors.push(JSON.stringify(data.params.args));
        if (data.method === 'Network.requestWillBeSent' && data.params.request.method==='POST' && data.params.request.url===base+'/estimate/') mutations.push(data.params.request.postData);
    };
    const send = (method, params = {}) => new Promise((resolve, reject) => { const key = ++id; pending.set(key, {resolve, reject}); socket.send(JSON.stringify({id:key, method, params})); });
    const evaluate = async expression => {
        const result = await send('Runtime.evaluate', {expression, awaitPromise:true, returnByValue:true});
        if (result.exceptionDetails) throw new Error(JSON.stringify(result.exceptionDetails));
        return result.result.value;
    };
    const until = async expression => {
        for (let attempt = 0; attempt < 100; attempt++) { if (await evaluate(expression)) return; await wait(50); }
        throw new Error(`Timeout: ${expression}`);
    };
    await send('Runtime.enable'); await send('Page.enable'); await send('Network.enable');
    await send('Page.navigate', {url:base+'/product/kontroller-stemax-fx210/'});
    await until(`document.readyState === 'complete' && document.querySelector('#estimate-modal')`);
    await wait(300);
    await evaluate(`const b=document.querySelector('button[formaction="/estimate/"]'); b.click(); b.click(); b.click();`);
    await until(`document.querySelector('#estimate-modal').open && document.querySelector('[data-estimate-item]') && !document.querySelector('[data-estimate-host]').hasAttribute('aria-busy')`);
    check(await evaluate(`location.pathname === '/product/kontroller-stemax-fx210/'`), 'product adds without navigation');
    check(await evaluate(`document.querySelectorAll('#estimate-request').length === 1`), 'one request form');
    check(await evaluate(`document.querySelector('[name="quantity"][id^="estimate-"]').value==='1'`), 'A: new estimate uses default product quantity');
    check(mutations.length===1, 'rapid repeated CTA sends one request');
    await evaluate(`document.querySelector('#estimate-name').value='Тест браузера'; document.querySelector('#estimate-object_type').value='Офис'; document.querySelector('input[value="installation"]').checked=true; document.querySelector('[data-step="1"]').click()`);
    await until(`document.querySelector('[name="quantity"][id^="estimate-"]')?.value === '2' && !document.querySelector('[data-estimate-host]').hasAttribute('aria-busy')`);
    check(await evaluate(`document.querySelector('#estimate-name').value==='Тест браузера' && document.querySelector('#estimate-object_type').value==='Офис' && document.querySelector('input[value="installation"]').checked`), 'draft survives quantity refresh');
    check(await evaluate(`document.querySelector('[data-line-total]').textContent.trim().length > 0 && document.querySelector('[data-estimate-total]').textContent.includes('₽')`), 'line and equipment totals rendered');
    check(mutations.length===2, 'D: one plus sends exactly one quantity update');
    const widths = [320,360,375,390,430,768,1024,1280,1440,1920];
    for (const width of widths) {
        await send('Emulation.setDeviceMetricsOverride', {width,height:900,deviceScaleFactor:1,mobile:width<768});
        await wait(300);
        const bounds = await evaluate(`(() => {const d=document.querySelector('#estimate-modal'), f=d.querySelector('.estimate-content__footer'), r=d.getBoundingClientRect(), b=f.getBoundingClientRect();return {width:r.width,left:r.left,right:r.right,bottom:r.bottom,footerBottom:b.bottom,footerTop:b.top,scroll:d.scrollWidth,client:d.clientWidth,page:document.documentElement.scrollWidth,viewport:innerWidth};})()`);
        check(bounds.left>=-1 && bounds.right<=width+1 && bounds.scroll<=bounds.client+1 && bounds.page<=bounds.viewport+1, `no overflow ${width}`);
        check(bounds.footerTop>=0 && bounds.footerBottom<=bounds.bottom+1, `footer inside dialog ${width}`);
        if ([390,1440].includes(width)) {
            const shot=await send('Page.captureScreenshot',{format:'png'});
            await writeFile(resolve(profile,`estimate-${width}.png`),Buffer.from(shot.data,'base64'));
        }
    }
    await evaluate(`document.querySelector('#estimate-modal [data-modal-close]').click()`);
    await until(`!document.querySelector('#estimate-modal').open`);
    check(await evaluate(`document.activeElement?.getAttribute('formaction')==='/estimate/' && document.body.style.position!== 'fixed'`), 'focus and scroll restored');
    await evaluate(`document.querySelector('button[formaction="/estimate/"]').click()`);
    await until(`document.querySelector('#estimate-modal').open && !document.querySelector('[data-estimate-host]').hasAttribute('aria-busy')`);
    check(await evaluate(`document.querySelector('[name="quantity"][id^="estimate-"]').value==='2'`), 'C: repeat product CTA preserves existing quantity');
    await evaluate(`document.querySelector('#estimate-modal [data-modal-close]').click()`);
    await until(`!document.querySelector('#estimate-modal').open`);
    const beforeHeader=mutations.length;
    await evaluate(`document.querySelector('a[href="/estimate/"]').click()`);
    await until(`document.querySelector('#estimate-modal').open && !document.querySelector('[data-estimate-host]').hasAttribute('aria-busy')`);
    check(await evaluate(`document.querySelector('#estimate-name').value==='Тест браузера'`), 'draft survives close and reopen');
    check(mutations.length===beforeHeader && await evaluate(`document.querySelector('[name="quantity"][id^="estimate-"]').value==='2'`), 'B: header open performs no mutations');
    // Trigger real server validation by bypassing native validation for this test.
    await evaluate(`const f=document.querySelector('#estimate-request'); f.noValidate=true; f.requestSubmit()`);
    await until(`!!document.querySelector('#estimate-phone-error') && !document.querySelector('[data-estimate-host]').hasAttribute('aria-busy')`);
    check(await evaluate(`document.activeElement.id === 'form-errors' && document.querySelector('#estimate-name').value==='Тест браузера'`), 'server errors focus and retain draft');
    await evaluate(`document.querySelector('#form-errors a[href="#estimate-phone"]').click()`);
    check(await evaluate(`document.querySelector('#estimate-modal').open`), 'field error links do not close modal');
    await evaluate(`window.estimateTestFetch=window.fetch; window.fetch=()=>Promise.reject(new TypeError('Test offline')); document.querySelector('[data-step="1"]').click()`);
    await until(`!document.querySelector('[data-estimate-host]').hasAttribute('aria-busy') && document.querySelector('[data-estimate-status]').textContent.includes('Не удалось')`);
    check(await evaluate(`document.querySelector('#estimate-name').value==='Тест браузера' && !document.querySelector('[data-estimate-success]')`), 'network failure keeps draft and never reports success');
    await evaluate(`window.fetch=window.estimateTestFetch; document.querySelector('#estimate-modal [data-modal-close]').click()`);
    await until(`!document.querySelector('#estimate-modal').open`);
    await evaluate(`document.querySelector('a[href="/estimate/"]').click()`);
    await until(`document.querySelector('#estimate-modal').open && !document.querySelector('[data-estimate-host]').hasAttribute('aria-busy')`);
    check(await evaluate(`document.querySelector('[name="quantity"][id^="estimate-"]').value === '2' && document.querySelector('#estimate-name').value==='Тест браузера'`), 'reopen reconciles server selection after failed network');
    await evaluate(`document.querySelector('.estimate-item__remove').click()`);
    await until(`!document.querySelector('[data-estimate-item]') && !document.querySelector('[data-estimate-host]').hasAttribute('aria-busy')`);
    check(await evaluate(`!!document.querySelector('#estimate-request [name=object_type]') && !document.querySelector('.estimate-content__footer button').disabled`), 'last removal keeps service requests available');
    await evaluate(`document.querySelector('#estimate-modal [data-modal-close]').click()`);
    await until(`!document.querySelector('#estimate-modal').open`);
    await evaluate(`document.querySelector('button[formaction="/estimate/"]').click()`);
    await until(`!!document.querySelector('#estimate-request') && !document.querySelector('[data-estimate-host]').hasAttribute('aria-busy')`);
    check(await evaluate(`document.querySelector('#estimate-name').value==='Тест браузера'`), 'draft survives empty selection and re-add');
    await send('Input.dispatchKeyEvent',{type:'keyDown',key:'Escape',code:'Escape',windowsVirtualKeyCode:27,nativeVirtualKeyCode:27});
    await send('Input.dispatchKeyEvent',{type:'keyUp',key:'Escape',code:'Escape',windowsVirtualKeyCode:27,nativeVirtualKeyCode:27});
    await until(`!document.querySelector('#estimate-modal').open`);
    check(await evaluate(`document.body.style.position !== 'fixed'`), 'Escape unlocks background');
    // Reload keeps the session selection; contact drafts intentionally stay page-local.
    await send('Page.reload');
    await until(`document.readyState==='complete' && document.querySelector('#estimate-modal')`);
    await wait(300);
    await evaluate(`document.querySelector('a[href="/estimate/"]').click()`);
    await until(`document.querySelector('#estimate-modal').open && !!document.querySelector('[data-estimate-item]') && !document.querySelector('[data-estimate-host]').hasAttribute('aria-busy')`);
    check(await evaluate(`document.querySelector('[name="quantity"][id^="estimate-"]').value==='1'`), 'E: session quantity survives reload');
    // Real catalog fixtures, no fake product IDs or saved orders/estimates.
    await evaluate(`window.estimateFixtures=[]; window.estimateOriginalId=document.querySelector('.estimate-item [name="product_id"]').value;`);
    await evaluate(`(async()=>{const seen=new Set([window.estimateOriginalId]);for(let page=1;page<=3&&estimateFixtures.length<9;page++){const listing=new DOMParser().parseFromString(await (await fetch('/shop/?page='+page)).text(),'text/html');for(const a of listing.querySelectorAll('.search__item h3 a')){const product=new DOMParser().parseFromString(await (await fetch(a.getAttribute('href'))).text(),'text/html');const button=product.querySelector('button[formaction="/estimate/"]');if(!button)continue;const f=button.form;const id=f.querySelector('[name="product_id"]').value;if(seen.has(id))continue;seen.add(id);estimateFixtures.push({id,csrf:f.querySelector('[name="csrf"]').value});if(estimateFixtures.length===9)break;}}})()`);
    check(await evaluate(`estimateFixtures.length===9`), 'ten available real product fixtures');
    const fixtureCount = async count => {
        await evaluate(`(async()=>{const selected=[...document.querySelectorAll('.estimate-item [name="product_id"]')].map(e=>e.value);for(const p of estimateFixtures.slice(0,${count-1})){if(selected.includes(p.id))continue;const r=await fetch('/estimate/',{method:'POST',body:new URLSearchParams({csrf:p.csrf,action:'add',product_id:p.id,quantity:'1',presentation:'modal'})});if(!r.ok)throw new Error('fixture add');}const r=await (await fetch('/estimate/?view=modal')).json();document.querySelector('[data-estimate-host]').innerHTML=r.html;document.querySelectorAll('[data-step]').forEach(e=>e.hidden=false);document.querySelectorAll('[data-estimate-fallback]').forEach(e=>e.hidden=true);for(const [id,value] of Object.entries({'estimate-name':'Тест браузера','estimate-phone':'+70000000001','estimate-email':'test@example.test','estimate-comment':'Проверка расчёта','estimate-object_type':'Офис','estimate-object_details':'Тестовые параметры объекта'}))document.getElementById(id).value=value;document.querySelectorAll('[name="services[]"],#estimate-consent').forEach(e=>e.checked=true);})()`);
    };
    const overflow = () => evaluate(`(()=>{const s=document.querySelector('.estimate-content__scroll'),l=document.querySelector('.estimate-items');return {content:s.scrollHeight-s.clientHeight,list:l.scrollHeight-l.clientHeight};})()`);
    await send('Emulation.setDeviceMetricsOverride',{width:1920,height:1080,deviceScaleFactor:1,mobile:false});
    await fixtureCount(1); await wait(250);
    let excess=await overflow();
    check(excess.content<=1 && excess.list<=1, '1920x1080 one product: no internal vertical scroll');
    await fixtureCount(3); await wait(250);
    excess=await overflow();
    check(excess.content<=1 && excess.list<=1, '1920x1080 three products: no internal vertical scroll');
    check(await evaluate(`document.querySelectorAll('[data-estimate-item]').length===3 && [...document.querySelectorAll('.estimate-item [name="quantity"]')].every(e=>e.value==='1')`), 'F: adding different products preserves all quantities');
    check(await evaluate(`new FormData(document.querySelector('#estimate-request')).getAll('services[]').length===2`), 'left services submit with the single right-side form');
    let shot=await send('Page.captureScreenshot',{format:'png'}); await writeFile(resolve(profile,'estimate-1920-three.png'),Buffer.from(shot.data,'base64'));
    await fixtureCount(10); await wait(250);
    excess=await overflow(); check(excess.list>1, 'ten products have available list scroll');
    await evaluate(`document.querySelector('.estimate-item__name').textContent='Очень длинное тестовое название оборудования '.repeat(15)`);
    for (const height of [600,768,900,1080]) {
        for (const width of [390,1024,1920]) {
            await send('Emulation.setDeviceMetricsOverride',{width,height,deviceScaleFactor:1,mobile:width<768}); await wait(100);
            check(await evaluate(`(()=>{const d=document.querySelector('#estimate-modal'),f=d.querySelector('.estimate-content__footer').getBoundingClientRect(),r=d.getBoundingClientRect();return d.scrollWidth<=d.clientWidth+1&&r.bottom<=innerHeight+1&&f.bottom<=r.bottom+1&&f.top>=0;})()`), `ten items, long name and visible footer ${width}x${height}`);
        }
    }
    check(errors.length===0, 'no browser console errors');
    console.log(`PASS: ${checks} Chromium modal/quantity/draft/layout/validation checks. Screenshots: ${profile}`);
} finally {
    if (socket?.readyState===WebSocket.OPEN) socket.close();
    browser.kill();
}
