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
const pending = new Map(), errors = [];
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
    await send('Runtime.enable'); await send('Page.enable');
    await send('Page.navigate', {url:base+'/product/kontroller-stemax-fx210/'});
    await until(`document.readyState === 'complete' && document.querySelector('#estimate-modal')`);
    await wait(300);
    await evaluate(`document.querySelector('button[formaction="/estimate/"]').click()`);
    await until(`document.querySelector('#estimate-modal').open && document.querySelector('[data-estimate-item]') && !document.querySelector('[data-estimate-host]').hasAttribute('aria-busy')`);
    check(await evaluate(`location.pathname === '/product/kontroller-stemax-fx210/'`), 'product adds without navigation');
    check(await evaluate(`document.querySelectorAll('#estimate-request').length === 1`), 'one request form');
    await evaluate(`document.querySelector('#estimate-name').value='Тест браузера'; document.querySelector('#estimate-object_type').value='Офис'; document.querySelector('input[value="installation"]').checked=true; document.querySelector('[data-step="1"]').click()`);
    await until(`document.querySelector('[name="quantity"][id^="estimate-"]')?.value === '2' && !document.querySelector('[data-estimate-host]').hasAttribute('aria-busy')`);
    check(await evaluate(`document.querySelector('#estimate-name').value==='Тест браузера' && document.querySelector('#estimate-object_type').value==='Офис' && document.querySelector('input[value="installation"]').checked`), 'draft survives quantity refresh');
    check(await evaluate(`document.querySelector('[data-line-total]').textContent.trim().length > 0 && document.querySelector('[data-estimate-total]').textContent.includes('₽')`), 'line and equipment totals rendered');
    const widths = [320,360,375,390,430,768,1024,1440];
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
    await evaluate(`document.querySelector('a[href="/estimate/"]').click()`);
    await until(`document.querySelector('#estimate-modal').open && !document.querySelector('[data-estimate-host]').hasAttribute('aria-busy')`);
    check(await evaluate(`document.querySelector('#estimate-name').value==='Тест браузера'`), 'draft survives close and reopen');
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
    check(await evaluate(`document.querySelector('.estimate-content__footer button').disabled`), 'last removal disables empty submission');
    await evaluate(`document.querySelector('#estimate-modal [data-modal-close]').click()`);
    await until(`!document.querySelector('#estimate-modal').open`);
    await evaluate(`document.querySelector('button[formaction="/estimate/"]').click()`);
    await until(`!!document.querySelector('#estimate-request') && !document.querySelector('[data-estimate-host]').hasAttribute('aria-busy')`);
    check(await evaluate(`document.querySelector('#estimate-name').value==='Тест браузера'`), 'draft survives empty selection and re-add');
    await send('Input.dispatchKeyEvent',{type:'keyDown',key:'Escape',code:'Escape',windowsVirtualKeyCode:27,nativeVirtualKeyCode:27});
    await send('Input.dispatchKeyEvent',{type:'keyUp',key:'Escape',code:'Escape',windowsVirtualKeyCode:27,nativeVirtualKeyCode:27});
    await until(`!document.querySelector('#estimate-modal').open`);
    check(await evaluate(`document.body.style.position !== 'fixed'`), 'Escape unlocks background');
    check(errors.length===0, 'no browser console errors');
    console.log(`PASS: ${checks} Chromium modal/quantity/draft/layout/validation checks. Screenshots: ${profile}`);
} finally {
    if (socket?.readyState===WebSocket.OPEN) socket.close();
    browser.kill();
}
