// Local imported catalogue, commerce and estimates enabled. No orders submitted.
import {startBrowser} from './browser-session.mjs';
import {resolve} from 'node:path';
import {writeFile} from 'node:fs/promises';
import assert from 'node:assert/strict';
const b = await startBrowser(resolve('storage/import/header-'+Date.now()));
const {send,evaluate:e,until,pause} = b;
const q = s => 'document.querySelector('+JSON.stringify(s)+')';
const click = s => e(q(s)+'.click()');
const key = (key,n) => send('Input.dispatchKeyEvent',{type:'keyDown',key,code:key,windowsVirtualKeyCode:n});
const size = (width,height=850) => send('Emulation.setDeviceMetricsOverride',{width,height,deviceScaleFactor:1,mobile:width<768});
const shot = async name => writeFile('storage/import/header-'+name+'.png', Buffer.from((await send('Page.captureScreenshot',{format:'png'})).data,'base64'));
async function tap(selector) {
    const [x,y] = await e('(()=>{const r='+q(selector)+'.getBoundingClientRect();return [r.x+r.width/2,r.y+r.height/2]})()');
    await send('Input.dispatchTouchEvent',{type:'touchStart',touchPoints:[{x,y}]});
    await send('Input.dispatchTouchEvent',{type:'touchEnd',touchPoints:[]});
}
async function hover(selector) {
    const [x,y] = await e('(()=>{const r='+q(selector)+'.getBoundingClientRect();return [r.x+r.width/2,r.y+r.height/2]})()');
    await send('Input.dispatchMouseEvent',{type:'mouseMoved',x,y});
    await pause(280);
}
try {
    await send('Page.navigate',{url:'http://127.0.0.1:8146/'});
    await until("document.querySelector('.shell-search [role=combobox]')");
    for (const width of [320,360,375,390,430,768,1024,1280,1440,1920]) {
        await size(width);
        await pause(240);
        assert(await e("document.documentElement.scrollWidth<=innerWidth && document.querySelector('.site-header__inner').offsetHeight<=80"),'header '+width);
        assert(await e("document.querySelector('.shell-cart b').textContent==='0'"));
        if (width<1024) {
            await click('.mobile-navigation__toggle');
            await pause(320);
            await click('.catalog-branch summary');
            await pause(220);
            if(width===390) await shot('drawer');
            assert(await e("document.querySelector('.catalog-menu__group:has(details[open])>a').offsetWidth>190"),'parent remains readable');
            assert(await e("document.querySelector('.catalog-node a').offsetWidth>0 && document.querySelector('.mobile-navigation__links').scrollWidth<=document.querySelector('.mobile-navigation__links').clientWidth+1"),'drawer '+width);
            await click('.catalog-branch summary');
            await click('.drawer-tabs button:last-child');
            if (width===390) await shot('sections');
            assert(await e("new Set([...document.querySelectorAll('#header-sections a')].map(a=>[a.offsetHeight,a.getBoundingClientRect().left,a.offsetWidth,getComputedStyle(a).lineHeight].join(':'))).size===1"),'section alignment '+width);
            assert(await e("document.querySelector('#header-sections a').offsetWidth>0 && document.querySelectorAll('.mobile-navigation__footer a[href^=tel]').length===2 && document.querySelector('.mobile-navigation__footer a[href^=mailto]').offsetWidth>0"));
            await key('Escape',27);
            await until("document.activeElement===document.querySelector('.mobile-navigation__toggle')");
            await click('.mobile-navigation__toggle');
            await click('.drawer-tabs button');
            await click('.mobile-navigation__close');
            await until("!document.querySelector('#mobile-menu').open && document.activeElement===document.querySelector('.mobile-navigation__toggle')");
        } else {
            assert(await e("!document.querySelector('.drawer-only').offsetWidth"),'no duplicate navigation');
            await e("document.activeElement.blur(); document.querySelector('.shell-search input').value=''");
            await click('.catalog-menu>summary');
            await pause(300);
            assert(await e("document.querySelectorAll('.site-utility nav a').length===5 && !document.querySelector('.site-utility a[href^=tel],.site-header__notice') && document.querySelectorAll('.shell-phones a[href^=tel]').length===2 && document.querySelector('.shell-phones a:last-child').offsetTop>document.querySelector('.shell-phones a').offsetTop && !document.querySelector('#header-sections a[href^=\"/estimate/\"]').offsetWidth"),'desktop links');
            await click('.catalog-branch summary');
            await pause(220);
            assert(await e("document.querySelector('.shell-email').getAttribute('href')==='mailto:sale@denors.ru' && document.querySelector('.shell-services').textContent==='Услуги монтажа и сервиса' && document.querySelector('.shell-services').offsetHeight===44 && document.querySelector('.shell-email').offsetHeight===44"),'service and email '+width);
            if(width===1280) await shot('desktop');
            assert(await e("(()=>{const row=document.querySelector('.catalog-menu__group:has(details[open])'), parent=row.querySelector('a').getBoundingClientRect(),child=row.querySelector('.catalog-node a').getBoundingClientRect();return child.top>=parent.bottom && child.right<=parent.right+1 && row.nextElementSibling.getBoundingClientRect().top>=child.bottom})()"),'inline category');
            const dims=await e("(()=>{const d=document.querySelector('.catalog-menu__body');return [d.clientWidth,d.scrollWidth,d.clientHeight,d.scrollHeight]})()");
            console.log(width,dims);
            assert(dims[0]>=dims[1] && dims[2]>=dims[3]-1,'mega dimensions');
            await key('Escape',27);
            assert(await e("!document.querySelector('.catalog-menu').open"));
        }
        if(width===390) await shot('phone');
        assert(await e("!document.querySelector('.shell-query').offsetWidth"),'collapsed search');
        const positions = "['.site-brand','.shell-phones','.shell-cart'].map(s=>document.querySelector(s).getBoundingClientRect().x)";
        const before = await e(positions);
        await click('.shell-search-open');
        assert.deepEqual(await e(positions),before);
        await click('.shell-search-close');
        assert(await e("document.activeElement.getAttribute('aria-expanded')==='false'"),'close button');
        await click('.shell-search button');
        await e("document.querySelector('.shell-search input').value='52';document.querySelector('.shell-search input').dispatchEvent(new Event('input'))");
        await until("document.querySelector('#shell-options a')?.pathname==='/product/kontroller-stemax-fx210/'");
        assert(await e("document.documentElement.scrollWidth<=innerWidth && document.activeElement.name==='q'"));
        await key('ArrowDown',40);
        assert(await e("document.activeElement.getAttribute('aria-activedescendant')==='suggestion-0'"));
        if(width===375) await shot('search');
        if(width===1280) await shot('search-wide');
        await key('ArrowUp',38);
        assert(await e("document.querySelector('#shell-options a:last-child').getAttribute('aria-selected')==='true'"));
        await key('Escape',27);
        assert(await e("document.querySelector('.shell-search input').value==='52' && !document.querySelector('.shell-query').offsetWidth"),'retain query');
        console.log('PASS',width);
    }
    await size(390);
    const panel = '.mobile-navigation__panel';
    const offset = () => e(q(panel)+'.getBoundingClientRect().left');
    await click('.mobile-navigation__toggle');
    await until("document.querySelector('#mobile-menu.is-open')");
    await pause(70);
    const opening = await offset();
    await pause(300);
    const opened = await offset();
    assert(opening > opened && opening < 390,'slide in');
    await click('.mobile-navigation__close');
    await pause(100);
    const closing = await offset();
    assert(closing > opened && closing < 390,'slide out');
    await until("!document.querySelector('#mobile-menu').open");
    for (let i=0; i<3; i++) {
        await click('.mobile-navigation__toggle');
        await pause(50);
        await click('.mobile-navigation__close');
        await click('.mobile-navigation__close');
        await pause(40);
    }
    await until("!document.querySelector('#mobile-menu').open && document.body.style.position!=='fixed'");
    await send('Emulation.setEmulatedMedia',{features:[{name:'prefers-reduced-motion',value:'reduce'}]});
    await click('.mobile-navigation__toggle');
    await click('.mobile-navigation__close');
    assert(await e("!document.querySelector('#mobile-menu').open"),'reduced motion');
    await send('Emulation.setEmulatedMedia',{features:[]});
    await size(768);
    await send('Emulation.setTouchEmulationEnabled',{enabled:true});
    await tap('.mobile-navigation__toggle');
    await pause(350);
    await tap('.catalog-branch summary');
    await until("document.querySelector('.catalog-branch[open]')");
    await tap('.catalog-menu__group:has(details[open]) + .catalog-menu__group summary');
    assert(await e("document.querySelectorAll('.catalog-branch[open]').length===1 && !document.querySelector('.catalog-branch').open"),'touch exclusive');
    await send('Input.dispatchTouchEvent',{type:'touchStart',touchPoints:[{x:20,y:150}]});
    await send('Input.dispatchTouchEvent',{type:'touchEnd',touchPoints:[]});
    await until("!document.querySelector('#mobile-menu').open");
    await send('Emulation.setTouchEmulationEnabled',{enabled:false});
    await size(1280);
    await pause(250);
    await hover('.catalog-menu>summary');
    const roots = await e("Array.from(document.querySelectorAll('.catalog-menu__group > details > summary'),s=>s.getAttribute('aria-controls'))");
    const selector = id => 'summary[aria-controls="'+id+'"]';
    for (const id of roots.slice(0,3)) {
        await hover(selector(id));
        assert(await e("document.querySelectorAll('.catalog-branch[open]').length===1 && document.querySelectorAll('.catalog-branch summary[aria-expanded=true]').length===1 && "+q(selector(id))+".getAttribute('aria-expanded')==='true'"),'exclusive hover '+id);
    }
    await hover('.catalog-branch[open] .catalog-node a');
    assert(await e(q(selector(roots[2]))+".getAttribute('aria-expanded')==='true'"),'hover child');
    await e(q(selector(roots[0]))+'.focus()');
    // Native summary activation needs a printable Enter event in CDP.
    await send('Input.dispatchKeyEvent',{type:'keyDown',key:'Enter',code:'Enter',windowsVirtualKeyCode:13,text:'\r'});
    await send('Input.dispatchKeyEvent',{type:'keyUp',key:'Enter',code:'Enter',windowsVirtualKeyCode:13});
    assert(await e(q(selector(roots[0]))+".getAttribute('aria-expanded')==='true' && document.querySelectorAll('.catalog-branch[open]').length===1"),'keyboard accordion');
    await key('Tab',9);
    assert(await e("document.activeElement.closest('.catalog-branch[open]')!==null"),'tab into branch');
    await key('Escape',27);
    await pause(100);
    assert(await e("!document.querySelector('.catalog-branch[open]')"),'reset on close');
    await send('Input.dispatchMouseEvent',{type:'mouseMoved',x:10,y:15});
    await size(1280,450);
    await e("document.activeElement.blur()");
    await hover('.catalog-menu>summary');
    await hover('.catalog-menu__group:has(details) a');
    assert(await e("document.querySelector('.catalog-menu[open] .catalog-branch[open] .catalog-node a').offsetWidth>0"));
    await e("document.querySelector('.catalog-column:last-child .catalog-menu__group:last-child>a').scrollIntoView({block:'nearest'})");
    assert(await e("document.querySelector('.catalog-column:last-child .catalog-menu__group:last-child>a').getBoundingClientRect().bottom<=innerHeight"));
    await e("document.querySelector('.catalog-all').focus()");
    await click('.shell-search button');
    await e("document.querySelector('.shell-search input').value='STEMAX';document.querySelector('.shell-search input').dispatchEvent(new Event('input'))");
    await until("document.querySelector('#shell-options a')?.textContent.includes('STEMAX')");
    assert(await e("!document.querySelector('.catalog-menu').open && document.querySelectorAll('#shell-options a').length<=7"));
    await key('ArrowDown',40);
    await key('Enter',13);
    await until("location.pathname.startsWith('/product/') && document.querySelector('.product-order')");
    await until("document.readyState==='complete'");
    await click('.product-order [formaction="/cart/"]');
    await until("document.querySelector('.shell-cart b').textContent==='1'");
    await size(390);
    await pause(320);
    await click('.mobile-navigation__toggle');
    await click('.drawer-tabs button:last-child');
    await click('#header-sections a[href="/estimate/"]');
    await until("document.querySelector('#estimate-modal').open && !document.querySelector('#mobile-menu').open");
    await key('Escape',27);
    await pause(400);
    assert(await e("document.activeElement===document.querySelector('.mobile-navigation__toggle')"),'return from estimate');
    await click('.mobile-navigation__toggle');
    await click('.drawer-tabs button');
    const href = await e("document.querySelector('.catalog-menu__group>a').pathname");
    await click('.catalog-menu__group>a');
    await until("location.pathname==="+JSON.stringify(href)+" && document.querySelector('main h1')");
    await until("document.readyState==='complete'");
    await click('[data-contact-open]');
    await until("document.querySelector('#contact-sheet').open");
    await key('Escape',27);
    await pause(350);
    await send('Emulation.setScriptExecutionDisabled',{value:true});
    await send('Page.navigate',{url:'http://127.0.0.1:8146/shop/?q=fx210'});
    await pause(450);
    const dom = await send('DOM.getDocument');
    for (const selector of ['.shell-search input[name=q]', '.catalog-menu a[href]', 'main a[href="/product/kontroller-stemax-fx210/"]']) {
        const {nodeId} = await send('DOM.querySelector',{nodeId:dom.root.nodeId,selector});
        assert(nodeId, 'no-JS '+selector);
    }
    await send('Emulation.setScriptExecutionDisabled',{value:false});
    assert.deepEqual(b.errors,[]);
    console.log('PASS hover, touch, backdrop, short viewport, search, cart, estimate, Glass, HTML fallback');
} finally { await b.close(); }
