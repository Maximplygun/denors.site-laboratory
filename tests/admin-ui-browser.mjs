import { spawnSync } from 'node:child_process';
import { readFile,writeFile } from 'node:fs/promises';
import { resolve } from 'node:path';
import { startBrowser } from './browser-session.mjs';
const base=process.argv[2]||'http://127.0.0.1:8122';if(!/^http:\/\/127\.0\.0\.1:\d+$/.test(base))throw new Error('Local server only.');
const create=spawnSync('php',['tests/admin-requests-fixture.php','create'],{encoding:'utf8',windowsHide:true});if(create.status!==0)throw new Error('Cannot create UI fixture.');
const file=create.stdout.trim(),fixture=JSON.parse(await readFile(file,'utf8')),profile=resolve('storage/import',`admin-ui-browser-${Date.now()}`);let browser,checks=0;
const check=(ok,label)=>{if(!ok)throw new Error('FAIL: '+label);checks++;};
try{
    browser=await startBrowser(profile);const {send,evaluate,until,pause}=browser;await send('Emulation.setFocusEmulationEnabled',{enabled:true});
    const navigate=async path=>{await send('Page.navigate',{url:base+path});await pause(180);await until(`document.readyState==='complete'`);};
    const size=async width=>{await send('Emulation.setDeviceMetricsOverride',{width,height:960,deviceScaleFactor:1,mobile:width<768});await pause(250);};
    await size(1440);await navigate('/admin/login/');
    check(await evaluate(`!document.querySelector('.admin-sidebar')&&!document.querySelector('.admin-mobile-nav')`),'login has no navigation');
    await until(`!!document.querySelector('[data-password-toggle]:not([hidden])')`);
    await evaluate(`document.querySelector('[data-password-toggle]').click()`);check(await evaluate(`document.querySelector('#password').type==='text'`),'password reveal');
    await evaluate(`document.querySelector('[data-password-toggle]').click()`);check(await evaluate(`document.querySelector('#password').type==='password'`),'password conceal');
    const shot=async name=>{const r=await send('Page.captureScreenshot',{format:'png'});await writeFile(resolve(profile,name),Buffer.from(r.data,'base64'));};
    await shot('login-1440.png');
    await evaluate(`document.querySelector('#email').value=${JSON.stringify(fixture.email)};document.querySelector('#password').value=${JSON.stringify(fixture.password)};document.querySelector('[data-login-submit]').click()`);
    await until(`location.pathname==='/admin/'&&document.readyState==='complete'`);
    check(await evaluate(`document.querySelectorAll('.admin-metric').length===4&&Math.abs(document.querySelector('#admin-sidebar').getBoundingClientRect().right-document.documentElement.clientWidth)<2`),'real metrics and right sidebar');
    check(await evaluate(`document.querySelector('.admin-login')===null&&document.querySelector('#admin-main h1').textContent==='Обзор'`),'dashboard');
    await evaluate(`document.querySelector('.admin-menu-toggle').click()`);check(await evaluate(`document.body.classList.contains('admin-compact')`),'desktop collapse');
    await navigate('/admin/products/');check(await evaluate(`document.body.classList.contains('admin-compact')`),'compact persisted');
    await evaluate(`document.querySelector('.admin-nav-group summary').click()`);check(await evaluate(`!document.body.classList.contains('admin-compact')`),'compact group expands for children');
    for(const path of ['/admin/','/admin/categories/','/admin/manufacturers/','/admin/content/?type=post','/admin/content/?type=service','/admin/content/?type=project','/admin/content/?type=review','/admin/requests/?type=order','/admin/requests/?type=estimate','/admin/requests/?type=inquiry','/admin/contact-settings/','/admin/security/','/admin/seo/']){
        await navigate(path);check(await evaluate(`document.querySelectorAll('.admin-header').length===1&&document.querySelectorAll('#admin-sidebar').length===1&&!!document.querySelector('#admin-main h1')`),'shared shell '+path);
    }
    await navigate('/admin/requests/?type=inquiry&new=1');
    await evaluate(`document.querySelector('#request-customer_name').value='UI клиент';document.querySelector('#request-comment').value='UI тест ${fixture.run}';document.querySelector('#request-source_note').value='Локальный тест';document.querySelector('#request-channel').value='other';document.querySelector('#admin-main form button').click()`);
    await until(`document.readyState==='complete'&&new URLSearchParams(location.search).has('id')`);
    await navigate('/admin/?tab=inquiry');check(await evaluate(`document.querySelector('#admin-latest-requests').textContent.includes('UI клиент')&&document.querySelector('.admin-header a[aria-label^="Новые заявки"]').getAttribute('aria-label')!=='Новые заявки: 0'`),'real inquiry / tab / badge');
    await size(390);await navigate('/admin/');await until(`!!document.querySelector('#admin-mobile-sidebar-host #admin-sidebar')`);
    await evaluate(`window.scrollTo(0,250)`);const scroll=await evaluate(`scrollY`);
    await evaluate(`document.querySelector('.admin-mobile-nav [data-admin-menu]').click()`);await until(`document.querySelector('#admin-drawer').open`);await pause(260);
    check(await evaluate(`document.body.style.position==='fixed'&&document.activeElement.closest('#admin-drawer')!==null`),'modal scroll lock and focus');
    for(let n=0;n<40;n++){await send('Input.dispatchKeyEvent',{type:'keyDown',key:'Tab',code:'Tab',windowsVirtualKeyCode:9});await send('Input.dispatchKeyEvent',{type:'keyUp',key:'Tab',code:'Tab',windowsVirtualKeyCode:9});}
    check(await evaluate(`document.activeElement.closest('#admin-drawer')!==null`),'focus trapped');
    await send('Input.dispatchKeyEvent',{type:'keyDown',key:'Escape',code:'Escape',windowsVirtualKeyCode:27});await send('Input.dispatchKeyEvent',{type:'keyUp',key:'Escape',code:'Escape',windowsVirtualKeyCode:27});await pause(300);
    check(await evaluate(`!document.querySelector('#admin-drawer').open&&document.body.style.position===''&&document.activeElement.matches('.admin-mobile-nav [data-admin-menu]')&&Math.abs(scrollY-${scroll})<2`),'Escape / focus / scroll restored');
    await evaluate(`document.querySelector('.admin-menu-toggle').click()`);await pause(260);
    await send('Input.dispatchMouseEvent',{type:'mousePressed',x:8,y:200,button:'left',clickCount:1});await send('Input.dispatchMouseEvent',{type:'mouseReleased',x:8,y:200,button:'left',clickCount:1});await pause(300);
    check(await evaluate(`!document.querySelector('#admin-drawer').open`),'overlay closes');
    await evaluate(`document.querySelector('.admin-menu-toggle').click()`);await pause(260);await size(1280);check(await evaluate(`!document.querySelector('#admin-drawer').open&&!!document.querySelector('#admin-sidebar-host #admin-sidebar')&&document.body.style.position===''`),'desktop breakpoint synchronizes');
    for(const width of [320,360,390,430,768,1024,1280,1440,1920]){
        await size(width);
        for(const path of ['/admin/','/admin/products/','/admin/contact-settings/','/admin/login/']){
            // Login redirects while authenticated; logged-out login is verified below.
            await navigate(path);check(await evaluate(`document.documentElement.scrollWidth<=innerWidth`),`no page overflow ${width} ${path}`);
        }
        if(width===390||width===1440){await navigate('/admin/');await shot(`dashboard-${width}.png`);}
    }
    await navigate('/admin/contact-settings/');await size(390);await evaluate(`document.querySelector('#request-phone1').focus()`);await until(`getComputedStyle(document.querySelector('.admin-mobile-nav')).visibility==='hidden'`);check(true,'typing hides bottom navigation');
    await evaluate(`document.querySelector('.admin-profile').open=true;document.querySelector('.admin-profile form button').click()`);await until(`location.pathname==='/admin/login/'&&document.readyState==='complete'`);check(true,'safe logout');
    for(const width of [320,360,390,430,768,1024,1280,1440,1920]){await size(width);check(await evaluate(`document.documentElement.scrollWidth<=innerWidth`),`login viewport ${width}`);if(width===390)await shot('login-390.png');}
    check(browser.errors.length===0,'no JavaScript runtime errors');console.log(`PASS: ${checks} admin shell/login/sidebar/widget/viewport browser checks. Screenshots: ${profile}`);
}catch(error){if(browser){console.log('UI diagnostics:',JSON.stringify(await browser.evaluate(`({path:location.pathname,active:document.activeElement?.id,width:innerWidth,wide:matchMedia('(min-width:64rem)').matches,classes:document.body.className})`)));console.log('Runtime errors:',browser.errors);const r=await browser.send('Page.captureScreenshot',{format:'png'});await writeFile(resolve(profile,'failure.png'),Buffer.from(r.data,'base64'));}throw error;}finally{
    if(browser)await browser.close();if(spawnSync('php',['tests/admin-requests-fixture.php','cleanup',file],{encoding:'utf8',windowsHide:true}).status!==0)throw new Error('UI fixture cleanup failed.');
}
