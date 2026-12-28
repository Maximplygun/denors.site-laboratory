import { writeFile } from 'node:fs/promises';
import { resolve } from 'node:path';
import { startBrowser } from './browser-session.mjs';
const base=process.argv[2]||'http://127.0.0.1:8123';if(!/^http:\/\/127\.0\.0\.1:\d+$/.test(base))throw new Error('Local server only.');
const profile=resolve('storage/import',`catalog-ui-browser-${Date.now()}`);let browser,checks=0;
const check=(ok,label)=>{if(!ok)throw new Error('FAIL: '+label);checks++;};
try{
    browser=await startBrowser(profile);const {send,evaluate,until,pause}=browser;await send('Emulation.setFocusEmulationEnabled',{enabled:true});
    const navigate=async path=>{await send('Page.navigate',{url:base+path});await pause(200);await until(`document.readyState==='complete'`);};
    const size=async width=>{await send('Emulation.setDeviceMetricsOverride',{width,height:960,deviceScaleFactor:1,mobile:width<768});await pause(200);};
    const shot=async name=>{const r=await send('Page.captureScreenshot',{format:'png'});await writeFile(resolve(profile,name),Buffer.from(r.data,'base64'));};
    await size(1440);await navigate('/shop/');
    check(await evaluate(`document.querySelectorAll('.catalog-category').length>0&&!document.querySelector('.catalog-product')&&!document.querySelector('[name="min"]')`),'category-first landing');
    check(await evaluate(`document.querySelectorAll('.shell-search input[name=q]').length===1 && !document.querySelector('.catalog-search')`),'single shell search');
    await evaluate(`document.querySelector('.catalog-cta__secondary').click()`);
    await until(`document.querySelector('#consultation').open`);
    await evaluate(`document.querySelector('.consultation__close').click()`);
    await until(`!document.querySelector('#consultation').open`);
    const parent=await evaluate(`document.querySelector('.catalog-category:has(.catalog-category__links) .catalog-category__main').getAttribute('href')`);
    await shot('catalog-1440.png');await navigate(parent);
    check(await evaluate(`!!document.querySelector('.catalog-category')&&!!document.querySelector('.catalog-product')&&document.querySelectorAll('h1').length===1`),'parent categories and products');
    await evaluate("document.querySelector('.catalog-cta__secondary').click()");
    await until("document.querySelector('#consultation').open");
    check(await evaluate("document.querySelector('#consult-comment').value.includes(document.querySelector('[data-category-name]').dataset.categoryName)"),'category consultation context');
    await evaluate("document.querySelector('.consultation__close').click()");
    await until("!document.querySelector('#consultation').open");
    const leaf=await evaluate(`document.querySelector('.catalog-category__main').getAttribute('href')`);await shot('category-1440.png');await navigate(leaf);
    check(await evaluate(`!document.querySelector('.catalog-category')&&!!document.querySelector('.catalog-siblings')`),'leaf and siblings');
    await shot('leaf-1440.png');
    await navigate('/video/?stock=instock&sort=name');
    check(await evaluate("document.querySelector('[name=stock]').value==='instock' && document.querySelectorAll('.catalog-stock').length>0 && [...document.querySelectorAll('.catalog-stock')].every(e=>e.classList.contains('catalog-stock--available'))"),'stock filter');
    check(await evaluate("[...document.querySelectorAll('.search__pagination a')].every(a=>a.search.includes('stock=instock') && a.search.includes('sort=name'))"),'pagination preserves stock and sorting');
    await navigate('/shop/?page=1');
    check(await evaluate(`!!document.querySelector('button[formaction="/cart/"]')&&!!document.querySelector('button[formaction="/estimate/"]')`),'real actions');
    const productId=await evaluate(`document.querySelector('.catalog-product__actions [name="product_id"]').value`);
    await evaluate(`const form=document.querySelector('.catalog-product__actions');form.requestSubmit(form.querySelector('button[formaction="/cart/"]'))`);
    await until(`location.pathname==='/cart/'&&document.readyState==='complete'`);
    check(await evaluate(`document.querySelector('[name="quantity"]').value==='1'`),'cart initial quantity one');
    await navigate('/shop/?page=1');await evaluate(`document.querySelector('.catalog-product__actions button[formaction="/estimate/"]').click()`);
    await until(`document.querySelector('#estimate-modal').open&&!!document.querySelector('#estimate-modal [name="quantity"]')`);
    check(await evaluate(`document.querySelector('#estimate-modal [name="quantity"]').value==='1'`),'estimate initial quantity one');
    await evaluate(`const q=document.querySelector('#estimate-modal [name="quantity"]');q.value='3';q.dispatchEvent(new Event('change',{bubbles:true}))`);await pause(800);
    await evaluate(`document.querySelector('#estimate-modal [data-modal-close]').click()`);await pause(300);
    await evaluate(`document.querySelector('.catalog-product__actions button[formaction="/estimate/"]').click()`);await pause(700);
    check(await evaluate(`document.querySelector('#estimate-modal [name="quantity"]').value==='3'`),'repeated add retains existing estimate quantity');
    await navigate(parent);await evaluate(`document.querySelector('[data-catalog-estimate]').click()`);
    await until(`document.querySelector('#estimate-modal').open&&!!document.querySelector('#estimate-modal [data-catalog-context]')`);
    check(await evaluate(`document.querySelector('#estimate-modal [name="services[]"][value="installation"]').checked&&document.querySelector('#estimate-modal [name="quantity"]').value==='3'`),'explicit service context and preserved products');
    await evaluate(`document.querySelector('#estimate-modal [name="services[]"][value="maintenance"]').checked=true;document.querySelector('#estimate-modal [name="name"]').value='Тестовый клиент'`);
    await evaluate(`document.querySelector('#estimate-modal [data-modal-close]').click()`);await pause(300);
    await evaluate(`document.querySelector('[data-catalog-estimate]').click()`);await pause(700);
    check(await evaluate(`document.querySelector('#estimate-modal [name="services[]"][value="maintenance"]').checked&&document.querySelector('#estimate-modal [name="name"]').value==='Тестовый клиент'`),'existing services and draft preserved');
    await navigate(leaf);await size(390);await until(`!document.querySelector('[data-catalog-filters]').hidden`);await evaluate(`document.querySelector('[data-catalog-filters]').click()`);await until(`document.querySelector('#catalog-filter-dialog').open`);await pause(250);
    check(await evaluate(`document.body.style.position==='fixed'&&document.activeElement.closest('#catalog-filter-dialog')!==null`),'mobile filter scroll lock/focus');
    await send('Input.dispatchKeyEvent',{type:'keyDown',key:'Escape',code:'Escape',windowsVirtualKeyCode:27});await send('Input.dispatchKeyEvent',{type:'keyUp',key:'Escape',code:'Escape',windowsVirtualKeyCode:27});await pause(300);
    check(await evaluate(`!document.querySelector('#catalog-filter-dialog').open&&document.body.style.position===''`),'filter Escape closes/restores');
    await evaluate(`document.querySelector('[data-catalog-filters]').click()`);await pause(250);await evaluate(`document.querySelector('#search-q').value='Контроллер';document.querySelector('#search-sort').value='name';document.querySelector('.catalog-filter-form').requestSubmit()`);
    await until(`document.readyState==='complete'&&location.search.includes('sort=name')`);check(await evaluate(`document.querySelector('#search-q').value==='Контроллер'`),'native search/filter URL retained');
    await navigate('/shop/?q=52');check(await evaluate(`!!document.querySelector('.catalog-product')&&document.querySelector('.shell-search input').value==='52'`),'SKU search');
    for(const width of [320,360,375,390,400,430,768,820,1024,1280,1366,1440,1920]){
        await size(width);
        for(const path of ['/shop/',parent,leaf,'/product-category/video/analogovue_videokameru/','/shop/?page=2','/']){await navigate(path);check(await evaluate(`document.documentElement.scrollWidth<=innerWidth`),`no overflow ${width} ${path}`);check(await evaluate(`[...document.querySelectorAll('.catalog-category__visual img,.catalog-product__image img,.category-media img')].every(img=>{const r=img.getBoundingClientRect(),p=img.parentElement.getBoundingClientRect();return r.top>=p.top-1&&r.bottom<=p.bottom+1})`),`images contained ${width} ${path}`);}
        if(width===390){await navigate('/shop/');await shot('catalog-390.png');await navigate(parent);await shot('category-390.png');}
    }
    check(browser.errors.length===0,'no runtime JS errors');console.log(`PASS: ${checks} catalog hierarchy/search/cart/estimate/filter/viewport browser checks. Screenshots: ${profile}. No order or estimate submitted.`);
}catch(error){if(browser){const r=await browser.send('Page.captureScreenshot',{format:'png'});await writeFile(resolve(profile,'failure.png'),Buffer.from(r.data,'base64'));}throw error;}finally{if(browser)await browser.close();}
