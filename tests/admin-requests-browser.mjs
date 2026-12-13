import { spawnSync } from 'node:child_process';
import { readFile,writeFile } from 'node:fs/promises';
import { resolve } from 'node:path';
import { startBrowser } from './browser-session.mjs';
const base=process.argv[2]||'http://127.0.0.1:8120';
if(!/^http:\/\/127\.0\.0\.1:\d+$/.test(base))throw new Error('Local server only.');
const create=spawnSync('php',['tests/admin-requests-fixture.php','create'],{encoding:'utf8',windowsHide:true});
if(create.status!==0)throw new Error('Cannot create request fixture.');
const file=create.stdout.trim(),fixture=JSON.parse(await readFile(file,'utf8'));
const profile=resolve('storage/import',`admin-requests-browser-${Date.now()}`);let browser,checks=0;
const check=(ok,label)=>{if(!ok)throw new Error('FAIL: '+label);checks++;};
try{
    browser=await startBrowser(profile);const {send,evaluate,until,pause}=browser;
    const navigate=async path=>{await send('Page.navigate',{url:base+path});await pause(150);await until(`document.readyState==='complete'`);};
    const role=name=>{if(spawnSync('php',['tests/admin-requests-fixture.php','role',file,name],{windowsHide:true}).status!==0)throw new Error('Cannot change fixture role.');};
    await navigate('/admin/requests/');check(await evaluate(`location.pathname==='/admin/login/'`),'guest redirected');
    await evaluate(`document.querySelector('#email').value=${JSON.stringify(fixture.email)};document.querySelector('#password').value=${JSON.stringify(fixture.password)};document.querySelector('[data-login-submit]').click()`);
    await until(`location.pathname==='/admin/'&&document.readyState==='complete'`);
    check(await evaluate(`!!document.querySelector('.request-summary')`),'dashboard counts');
    await navigate('/admin/requests/?type=inquiry&new=1');
    await evaluate(`document.querySelector('#request-customer_name').value='Проверочный клиент';document.querySelector('#request-channel').value='other';document.querySelector('#request-comment').value='Обращение ${fixture.run}';document.querySelector('#request-source_note').value='Тест локально ${fixture.run}';document.querySelector('#admin-main form button').click()`);
    await until(`document.readyState==='complete'&&new URLSearchParams(location.search).has('id')`);
    const card=await evaluate(`location.pathname+location.search`);check(await evaluate(`document.querySelector('h2').textContent.startsWith('Заявка #')`),'native inquiry created');
    await evaluate(`document.querySelector('#request-status').value='in_progress';document.querySelector('#request-note').value='PRIVATE-${fixture.run} <script>bad()</script>';document.querySelector('#admin-main form button').click()`);
    await until(`document.readyState==='complete'&&document.querySelector('[name="version"]')?.value==='1'`);
    check(await evaluate(`document.querySelector('.request-event').textContent.includes('PRIVATE-${fixture.run}')&&!document.querySelector('.request-event script')`),'escaped note and history');
    await navigate('/admin/requests/?type=inquiry&status=in_progress');
    check(await evaluate(`document.querySelector('tbody').textContent.includes('Проверочный клиент')`),'filter finds inquiry');
    await navigate('/admin/contact-settings/');
    await evaluate(`document.querySelector('[name="mobile_panel"]').checked=false;document.querySelector('#admin-main form button').click()`);
    await until(`document.readyState==='complete'&&!document.querySelector('[name="mobile_panel"]')?.checked`);
    await navigate('/');check(await evaluate(`!document.querySelector('.mobile-bar')&&!document.body.textContent.includes('PRIVATE-${fixture.run}')`),'panel setting and privacy');
    await navigate('/admin/contact-settings/');await evaluate(`document.querySelector('[name="mobile_panel"]').checked=true;document.querySelector('#admin-main form button').click()`);
    await until(`document.readyState==='complete'&&document.querySelector('[name="mobile_panel"]')?.checked`);
    await navigate('/');check(await evaluate(`!!document.querySelector('.mobile-bar')`),'panel restored');
    role('manager');await navigate(card);check(await evaluate(`!!document.querySelector('#request-note')&&!document.querySelector('a[href="/admin/contact-settings/"]')`),'manager processing and hidden settings');
    role('editor');await navigate(card);check(await evaluate(`document.body.textContent.includes('Доступ запрещён')&&!document.querySelector('#request-note')&&!document.body.textContent.includes('PRIVATE-${fixture.run}')`),'editor no PII');
    role('administrator');
    for(const width of [320,360,375,390,400,430,768,1024,1440]){
        await send('Emulation.setDeviceMetricsOverride',{width,height:900,deviceScaleFactor:1,mobile:width<768});
        for(const path of [card,'/admin/requests/','/admin/contact-settings/']){
            await navigate(path);check(await evaluate(`document.documentElement.scrollWidth<=innerWidth`),`no page overflow ${width} ${path.split('?')[0]}`);
        }
        if(width===390||width===1440){await navigate(card);const shot=await send('Page.captureScreenshot',{format:'png'});await writeFile(resolve(profile,`requests-${width}.png`),Buffer.from(shot.data,'base64'));}
    }
    await send('Input.dispatchKeyEvent',{type:'keyDown',key:'Tab',code:'Tab',windowsVirtualKeyCode:9});await send('Input.dispatchKeyEvent',{type:'keyUp',key:'Tab',code:'Tab',windowsVirtualKeyCode:9});
    check(await evaluate(`document.activeElement!==document.body`),'keyboard focus');
    check(browser.errors.length===0,'no runtime JS errors');
    console.log(`PASS: ${checks} browser request/settings/role/viewport checks. Screenshots: ${profile}`);
}finally{
    if(browser)await browser.close();
    if(spawnSync('php',['tests/admin-requests-fixture.php','cleanup',file],{encoding:'utf8',windowsHide:true}).status!==0)throw new Error('Request fixture cleanup failed.');
}
