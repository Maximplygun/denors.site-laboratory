import { spawnSync } from 'node:child_process';
import { readFile,writeFile } from 'node:fs/promises';
import { resolve } from 'node:path';
import { startBrowser } from './browser-session.mjs';
const base=process.argv[2]||'http://127.0.0.1:8121';if(!/^http:\/\/127\.0\.0\.1:\d+$/.test(base))throw new Error('Local server only.');
const create=spawnSync('php',['tests/admin-seo-fixture.php','create'],{encoding:'utf8',windowsHide:true});if(create.status!==0)throw new Error('Cannot create SEO fixture.');
const file=create.stdout.trim(),fixture=JSON.parse(await readFile(file,'utf8')),profile=resolve('storage/import',`admin-seo-browser-${Date.now()}`);let browser,checks=0;
const check=(ok,label)=>{if(!ok)throw new Error('FAIL: '+label);checks++;};
try{
    browser=await startBrowser(profile);const {send,evaluate,until,pause}=browser;
    const navigate=async path=>{await send('Page.navigate',{url:base+path});await pause(150);await until(`document.readyState==='complete'`);};
    const role=name=>{if(spawnSync('php',['tests/admin-seo-fixture.php','role',file,name],{windowsHide:true}).status!==0)throw new Error('Cannot change fixture role.');};
    const card='/admin/seo/?key='+fixture.key,title='SEO браузер '+fixture.run;
    await navigate(card);check(await evaluate(`location.pathname==='/admin/login/'`),'guest redirected');
    await evaluate(`document.querySelector('#email').value=${JSON.stringify(fixture.email)};document.querySelector('#password').value=${JSON.stringify(fixture.password)};document.querySelector('[data-login-submit]').click()`);
    await until(`location.pathname==='/admin/'&&document.readyState==='complete'`);check(await evaluate(`!!document.querySelector('a[href="/admin/seo/"]')`),'SEO navigation');
    await navigate(card);await evaluate(`document.querySelector('#seo-title').value=${JSON.stringify(title)};document.querySelector('#seo-description').value='Уникальное описание ${fixture.run}';document.querySelector('#seo-body_text').value=${JSON.stringify('## Проверка\n\nТекст '+fixture.run+' <script>bad()</script>')};document.querySelector('button[value="save_draft"]').click()`);
    await until(`document.readyState==='complete'&&document.querySelector('[name="version"]')?.value==='${fixture.version+1}'`);check(true,'native draft saved');
    await navigate('/about_us/');check(await evaluate(`document.title!==${JSON.stringify(title)}`),'draft not public');
    await navigate(card+'&preview=1');check(await evaluate(`document.querySelector('.content-preview').textContent.includes(${JSON.stringify(title)})&&!document.querySelector('.content-preview script')`),'protected escaped preview');
    await navigate(card);await evaluate(`document.querySelector('button[value="publish"]').click()`);
    await until(`document.readyState==='complete'&&document.querySelector('[name="version"]')?.value==='${fixture.version+2}'`);
    await navigate('/about_us/');check(await evaluate(`document.title===${JSON.stringify(title)}&&document.querySelector('link[rel="canonical"]').href===${JSON.stringify(base+'/about_us/')}&&document.querySelectorAll('h1').length===1&&!document.querySelector('.seo-content script')`),'published original URL/canonical/H1');
    role('editor');await navigate(card);check(await evaluate(`!!document.querySelector('button[value="save_draft"]')&&!document.querySelector('button[value="publish"]')`),'editor cannot publish');
    role('manager');await navigate(card);check(await evaluate(`document.body.textContent.includes('Доступ запрещён')&&!document.querySelector('#seo-title')`),'manager denied');
    role('administrator');
    for(const width of [320,360,375,390,400,430,768,1024,1440]){
        await send('Emulation.setDeviceMetricsOverride',{width,height:900,deviceScaleFactor:1,mobile:width<768});
        for(const path of [card,'/admin/seo/','/about_us/']){await navigate(path);check(await evaluate(`document.documentElement.scrollWidth<=innerWidth`),`no page overflow ${width} ${path.split('?')[0]}`);}
        if(width===390||width===1440){await navigate(card);const shot=await send('Page.captureScreenshot',{format:'png'});await writeFile(resolve(profile,`seo-${width}.png`),Buffer.from(shot.data,'base64'));}
    }
    await send('Input.dispatchKeyEvent',{type:'keyDown',key:'Tab',code:'Tab',windowsVirtualKeyCode:9});await send('Input.dispatchKeyEvent',{type:'keyUp',key:'Tab',code:'Tab',windowsVirtualKeyCode:9});check(await evaluate(`document.activeElement!==document.body`),'keyboard focus');
    check(browser.errors.length===0,'no runtime JS errors');console.log(`PASS: ${checks} browser SEO draft/publication/role/viewport checks. Screenshots: ${profile}`);
}finally{
    if(browser)await browser.close();if(spawnSync('php',['tests/admin-seo-fixture.php','cleanup',file],{encoding:'utf8',windowsHide:true}).status!==0)throw new Error('SEO fixture cleanup failed.');
}
