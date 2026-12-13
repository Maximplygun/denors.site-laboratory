import { spawnSync } from 'node:child_process';
import { readFile,writeFile } from 'node:fs/promises';
import { resolve } from 'node:path';
import { startBrowser } from './browser-session.mjs';
const base=process.argv[2]||'http://127.0.0.1:8119';if(!/^http:\/\/127\.0\.0\.1:\d+$/.test(base))throw new Error('Local server only');
const create=spawnSync('php',['tests/admin-content-fixture.php','create'],{encoding:'utf8',windowsHide:true});if(create.status!==0)throw new Error('Cannot create local content fixture');
const file=create.stdout.trim(),fixture=JSON.parse(await readFile(file,'utf8'));const profile=resolve('storage/import',`admin-content-browser-${Date.now()}`);let browser,checks=0;
const check=(ok,label)=>{if(!ok)throw new Error('FAIL: '+label);checks++;};
try{
    browser=await startBrowser(profile);const {send,evaluate,until,pause}=browser;
    const navigate=async path=>{await send('Page.navigate',{url:base+path});await pause(150);await until(`document.readyState==='complete'`);};
    const contentUrl=(kind,key)=>'/admin/content/?'+new URLSearchParams({type:kind,key}).toString();
    await navigate('/admin/content/');check(await evaluate(`location.pathname==='/admin/login/'`),'guest redirected');
    await evaluate(`document.querySelector('#email').value=${JSON.stringify(fixture.email)};document.querySelector('#password').value=${JSON.stringify(fixture.password)};document.querySelector('[data-login-submit]').click()`);
    await until(`location.pathname==='/admin/'&&document.readyState==='complete'`);check(await evaluate(`!!document.querySelector('a[href="/admin/content/?type=page"]')`),'content navigation');
    await navigate(contentUrl('page',fixture.pageKey));
    const title='Текст браузера '+fixture.run;
    await evaluate(`document.querySelector('#content-title').value=${JSON.stringify(title)};document.querySelector('#content-h1').value=${JSON.stringify(title)};document.querySelector('#content-body_text').value=${JSON.stringify('## Раздел\n\n'+title+' <script>bad()</script>')};document.querySelector('button[value="save_draft"]').click()`);
    await until(`document.readyState==='complete'&&document.querySelector('[name="version"]')?.value==='${fixture.version+1}'`);
    check(true,'native draft saved');
    await navigate('/about_us/');check(await evaluate(`!document.querySelector('main').textContent.includes(${JSON.stringify(title)})`),'draft absent from public body');
    await navigate(contentUrl('page',fixture.pageKey)+'&preview=1');check(await evaluate(`document.querySelector('.content-preview').textContent.includes(${JSON.stringify(title)})&&!document.querySelector('.content-preview script')`),'escaped protected preview');
    await navigate(contentUrl('page',fixture.pageKey));await evaluate(`document.querySelector('button[value="publish"]').click()`);
    await until(`document.readyState==='complete'&&document.querySelector('[name="version"]')?.value==='${fixture.version+2}'`);
    await navigate('/about_us/');check(await evaluate(`document.querySelector('h1').textContent===${JSON.stringify(title)}&&!document.querySelector('main script')`),'published original route');
    await navigate('/admin/content/?type=review&new=1');
    const reviewTitle='Отзыв '+fixture.run;
    await evaluate(`document.querySelector('#content-title').value=${JSON.stringify(reviewTitle)};document.querySelector('#content-body_text').value='Проверочный текст отзыва';document.querySelector('#content-author').value='Тестовый автор';document.querySelector('#content-source_note').value='PRIVATE-SOURCE';document.querySelector('#content-confirmed').checked=true;document.querySelector('button[value="publish"]').click()`);
    await until(`document.readyState==='complete'&&!!document.querySelector('button[value="unpublish"]')`);
    await navigate('/reviews/');check(await evaluate(`document.querySelector('main').textContent.includes(${JSON.stringify(reviewTitle)})&&!document.querySelector('main').textContent.includes('PRIVATE-SOURCE')`),'review published without private source');
    await navigate(contentUrl('layout',fixture.layoutKey));await evaluate(`document.querySelector('[name="reviews"]').checked=true;document.querySelector('button[value="publish"]').click()`);
    await until(`document.readyState==='complete'&&!!document.querySelector('button[value="unpublish"]')`);
    await navigate('/');check(await evaluate(`document.querySelector('#home-content-reviews')?.textContent==='Отзывы клиентов'&&document.querySelector('main').textContent.includes(${JSON.stringify(reviewTitle)})`),'home collection visibility');
    await navigate(contentUrl('page',fixture.pageKey));
    for(const width of [320,360,390,768,1024,1440]){
        await send('Emulation.setDeviceMetricsOverride',{width,height:900,deviceScaleFactor:1,mobile:width<768});await pause(150);
        check(await evaluate(`document.documentElement.scrollWidth<=innerWidth`),'content editor no overflow '+width);
        if([390,1440].includes(width)){const shot=await send('Page.captureScreenshot',{format:'png'});await writeFile(resolve(profile,`editor-${width}.png`),Buffer.from(shot.data,'base64'));}
    }
    const role=spawnSync('php',['tests/admin-content-fixture.php','role',file,'editor'],{windowsHide:true});if(role.status!==0)throw new Error('Cannot switch test role');
    await navigate(contentUrl('page',fixture.pageKey));check(await evaluate(`!!document.querySelector('button[value="save_draft"]')&&!document.querySelector('button[value="publish"]')&&!document.querySelector('button[value="unpublish"]')`),'editor has no publishing controls');
    check(browser.errors.length===0,'no runtime JavaScript errors');
    console.log(`PASS: ${checks} Chromium content/draft/preview/publication/visibility/role/layout checks. Screenshots: ${profile}`);
}finally{
    await browser?.close();
    const cleanup=spawnSync('php',['tests/admin-content-fixture.php','cleanup',file],{encoding:'utf8',windowsHide:true});if(cleanup.status!==0)throw new Error('Content fixture cleanup failed; private fixture retained');
}
