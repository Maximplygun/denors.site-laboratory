// Real local Chromium UI test. All test edits/accounts are restored in finally.
import { spawn, spawnSync } from 'node:child_process';
import { mkdir,readFile,writeFile } from 'node:fs/promises';
import { resolve } from 'node:path';
const base=process.argv[2]||'http://127.0.0.1:8118';
if(!/^http:\/\/127\.0\.0\.1:\d+$/.test(base))throw new Error('Local server only.');
const create=spawnSync('php',['tests/admin-catalog-fixture.php','create'],{encoding:'utf8',windowsHide:true});
if(create.status!==0)throw new Error('Cannot create private local fixture.');
const file=create.stdout.trim();const fixture=JSON.parse(await readFile(file,'utf8'));
const profile=resolve('storage/import',`admin-catalog-browser-${Date.now()}`);await mkdir(profile,{recursive:true});
let browser,socket,id=0,checks=0;const pending=new Map(),errors=[];
const pause=ms=>new Promise(resolve=>setTimeout(resolve,ms));
const check=(ok,label)=>{if(!ok)throw new Error('FAIL: '+label);checks++;};
try{
    browser=spawn(process.env.CHROME_BINARY||'C:/Program Files/Google/Chrome/Application/chrome.exe',['--headless=new','--remote-debugging-port=0',`--user-data-dir=${profile}`,'--no-first-run','--disable-extensions','--disable-background-networking','about:blank'],{windowsHide:true});
    const endpoint=await new Promise((resolve,reject)=>{let text='';const timer=setTimeout(()=>reject(new Error('Browser timeout')),15000);browser.on('error',reject);browser.stderr.on('data',chunk=>{text+=chunk;const m=text.match(/DevTools listening on (ws:\/\/[^\s]+)/);if(m){clearTimeout(timer);resolve(m[1]);}});});
    const port=new URL(endpoint).port;const targets=await(await fetch(`http://127.0.0.1:${port}/json/list`)).json();socket=new WebSocket(targets.find(t=>t.type==='page').webSocketDebuggerUrl);
    await new Promise((resolve,reject)=>{socket.onopen=resolve;socket.onerror=reject;});
    socket.onmessage=event=>{const message=JSON.parse(event.data);if(message.id){const call=pending.get(message.id);pending.delete(message.id);message.error?call.reject(new Error(message.error.message)):call.resolve(message.result);}if(message.method==='Runtime.exceptionThrown')errors.push(message.params.exceptionDetails.exception?.description??message.params.exceptionDetails.text);if(message.method==='Runtime.consoleAPICalled'&&message.params.type==='error')errors.push('console error');};
    const send=(method,params={})=>new Promise((resolve,reject)=>{const key=++id;pending.set(key,{resolve,reject});socket.send(JSON.stringify({id:key,method,params}));});
    const evaluate=async expression=>{const r=await send('Runtime.evaluate',{expression,awaitPromise:true,returnByValue:true});if(r.exceptionDetails)throw new Error(r.exceptionDetails.text);return r.result.value;};
    const until=async expression=>{for(let n=0;n<100;n++){if(await evaluate(expression))return;await pause(50);}throw new Error('Timeout waiting for UI state. '+expression);};
    const navigate=async path=>{await send('Page.navigate',{url:base+path});await pause(150);await until(`document.readyState==='complete'`);};
    await send('Runtime.enable');await send('Page.enable');
    await navigate('/admin/products/');check(await evaluate(`location.pathname==='/admin/login/'`),'guest redirected');
    // Fixture credentials stay inside this isolated browser/local process and are never logged.
    await evaluate(`document.querySelector('#email').value=${JSON.stringify(fixture.email)};document.querySelector('#password').value=${JSON.stringify(fixture.password)};document.querySelector('[data-login-submit]').click()`);
    await until(`location.pathname==='/admin/'&&document.readyState==='complete'`);
    check(await evaluate(`!!document.querySelector('a[href="/admin/products/"]')&&!document.querySelector('a[href="/admin/security/"]')`),'editor catalog navigation, no audit link');
    await navigate('/admin/products/');check(await evaluate(`document.querySelectorAll('tbody tr').length>0`),'paginated real product list');
    const widths=[320,360,375,390,430,768,1024,1280,1440,1920];
    for(const width of widths){
        await send('Emulation.setDeviceMetricsOverride',{width,height:900,deviceScaleFactor:1,mobile:width<768});
        await pause(100);
        check(await evaluate('document.documentElement.scrollWidth<=innerWidth'),'list width '+width);
    }
    await navigate('/admin/products/?q='+fixture.product.source_id);
    const quick=`.price-inline[action$="id=${fixture.product.source_id}"]`;
    await evaluate(`{const f=document.querySelector('${quick}'); f.elements.price.value='3456,78'; f.elements.price.dispatchEvent(new Event('input',{bubbles:true})); f.requestSubmit()}`);
    await until(`document.querySelector('${quick}').elements.version.value==='${fixture.product.version+1}'`);
    check(true,'quick save');
    await navigate('/admin/manufacturers/');
    const makerName='Тест браузера '+fixture.id;
    await evaluate(`document.querySelector('#manufacturer-new').value=${JSON.stringify(makerName)};document.querySelector('#manufacturer-new').form.requestSubmit()`);
    await until(`document.readyState==='complete'&&[...document.querySelectorAll('input[name="name"]')].some(e=>e.value===${JSON.stringify(makerName)})`);
    check(true,'manufacturer created via native POST');
    await navigate('/admin/products/?id='+fixture.product.source_id);
    check(await evaluate("document.querySelectorAll('.editor-tabs button').length===6 && document.querySelector('.rich-box').isContentEditable"),'editor ready');
    await evaluate("document.querySelector('.editor-tabs button:nth-child(3)').click();document.querySelector('[data-add]').click()");
    check(await evaluate("document.querySelectorAll('.attr-row').length>=2"),'dynamic rows');
    await evaluate("document.querySelector('.editor-tabs button:nth-child(2)').click();document.querySelector('.rich-box').innerHTML='<h2>Проверка</h2><h3>Раздел</h3><ul><li>Пункт</li></ul><ol><li>Шаг</li></ol><a href=/shop/>Каталог</a>'");
    await evaluate("document.querySelector('[name=manual_title]').value='SEO '+document.querySelector('#catalog-name').value;document.querySelector('[name=manual_description]').value='Тест метаданных';");
    await evaluate("(async()=>{const canvas=document.createElement('canvas');const blob=await new Promise(resolve=>canvas.toBlob(resolve));const t=new DataTransfer();t.items.add(new File([blob],'test.png',{type:'image/png'}));document.querySelector('input[type=file]').files=t.files;document.querySelector('.edit-photo input[name$=\"[alt]\"]').value='Тест ALT';})()");
    await evaluate("document.querySelector('[name=manual_title]').dispatchEvent(new Event('input',{bubbles:true}))");
    check(await evaluate("document.querySelector('.search-snippet strong').textContent.startsWith('SEO ')"),'live snippet');
    await evaluate("document.querySelector('.editor-tabs button:last-child').click();const search=document.querySelector('.link-picker input');search.value='STEMAX';search.dispatchEvent(new Event('input',{bubbles:true}))");
    await until("!!document.querySelector('.link-results button')");
    await evaluate("document.querySelector('.link-results button').click()");
    const linked=await evaluate("document.querySelector('[name=related]').value");
    check(!!linked,'lookup selection');
    await evaluate("document.querySelector('.link-selected [data-id]').click()");
    check(await evaluate("!document.querySelector('[name=related]').value"),'remove selection');
    await evaluate("document.querySelector('.link-picker input').value='STEMAX';document.querySelector('.link-picker input').dispatchEvent(new Event('input',{bubbles:true}))");
    await until("!!document.querySelector('.link-results button')");
    await evaluate("document.querySelector('.link-results button').click()");
    const newVersion=fixture.product.version+2;
    await evaluate(`document.querySelector('#catalog-name').value='Проверка UI ${fixture.id}';document.querySelector('#catalog-h1').value='Проверка UI ${fixture.id}';document.querySelector('#catalog-price').value='2345.67';document.querySelector('.attr-row input').value='Напряжение';document.querySelector('.attr-row input:last-of-type').value='12 В';document.querySelector('#catalog-manufacturer').value=[...document.querySelector('#catalog-manufacturer').options].find(e=>e.textContent===${JSON.stringify(makerName)}).value;document.querySelector('.catalog-form').requestSubmit()`);
    await until(`document.readyState==='complete'&&document.querySelector('.catalog-form [name="version"]')?.value==='${newVersion}'`);
    check(await evaluate(`document.querySelector('#catalog-price').value==='2345.67'&&document.querySelector('.attr-row input:last-of-type').value==='12 В'`),'native POST saved and reloaded price/specifications');
    check(await evaluate("document.querySelector('[name=related]').value")===linked,'saved links');
    for(const width of widths){
        await send('Emulation.setDeviceMetricsOverride',{width,height:900,deviceScaleFactor:1,mobile:width<768});await pause(150);
        check(await evaluate(`document.documentElement.scrollWidth<=innerWidth`),'edit form no overflow '+width);
        if(width<768) check(await evaluate("document.querySelector('.admin-form-actions').getBoundingClientRect().top>=document.querySelector('.editor-tabs').getBoundingClientRect().bottom"),'save controls clear tabs '+width);
        if([390,1440].includes(width)){const shot=await send('Page.captureScreenshot',{format:'png'});await writeFile(resolve(profile,`edit-${width}.png`),Buffer.from(shot.data,'base64'));}
    }
    check(await evaluate("!!document.querySelector('.edit-photo img[src^=\"/uploads/products/\"]')"),'WebP uploaded');
    await navigate(fixture.product.original_path);
    check(await evaluate("document.querySelector('.product__photo img').alt==='Тест ALT' && document.querySelector('.product-rich h3').textContent==='Раздел' && document.title.startsWith('SEO ')"),'alt, html, seo');
    check(await evaluate(`document.querySelector('h1').textContent==='Проверка UI ${fixture.id}'&&document.body.textContent.includes(${JSON.stringify(makerName)})&&document.body.textContent.includes('12 В')`),'same original public URL displays confirmed edits');
    await navigate('/admin/categories/');check(await evaluate(`document.querySelectorAll('tbody tr').length>0`),'real category hierarchy list');
    await navigate('/admin/categories/?new=1');
    check(await evaluate("document.querySelector('.rich-box').isContentEditable && !document.querySelector('[name=publish]').checked"),'category editor creates a draft');
    await evaluate("document.querySelector('.rich-box').innerHTML='<h3>Текст</h3>';document.querySelector('.rich-box').dispatchEvent(new Event('input',{bubbles:true}))");
    check(await evaluate("document.querySelector('[name=rich_html]').value==='<h3>Текст</h3>'"),'shared rich editor sync');
    for (const width of [320,390,768,1280]) {
        await send('Emulation.setDeviceMetricsOverride',{width,height:900,deviceScaleFactor:1,mobile:width<768});
        await pause(120);
        check(await evaluate('document.documentElement.scrollWidth<=innerWidth'),'category editor width '+width);
    }
    check(errors.length===0,'no browser console errors '+JSON.stringify(errors));
    console.log(`PASS: ${checks} Chromium catalog/role/forms/public data/layout checks. Screenshots: ${profile}`);
}finally{
    if(socket?.readyState===WebSocket.OPEN)socket.close();browser?.kill();
    const cleanup=spawnSync('php',['tests/admin-catalog-fixture.php','cleanup',file],{encoding:'utf8',windowsHide:true});
    if(cleanup.status!==0)throw new Error('Local fixture cleanup failed; private fixture file retained.');
}
