import {startBrowser} from './browser-session.mjs';
import {resolve} from 'node:path';
import assert from 'node:assert/strict';

const browser = await startBrowser(resolve('storage/import/services-'+Date.now()));
const {send,evaluate:e,until,pause} = browser;
const base = 'http://127.0.0.1:8148';
const click = selector => e('document.querySelector('+JSON.stringify(selector)+').click()');
async function visit(path) {
    await send('Page.navigate',{url:base+path});
    await until("location.pathname==="+JSON.stringify(path)+" && document.readyState==='complete' && !!document.querySelector('.services')");
}
try {
    await visit('/uslugi/');
    const paths = await e("[...document.querySelectorAll('.service-card')].map(a=>a.pathname)");
    assert.equal(paths.length,5);
    for (const width of [320,360,375,390,430,768,1024,1280,1440,1920]) {
        await send('Emulation.setDeviceMetricsOverride',{width,height:900,deviceScaleFactor:1,mobile:width<1024});
        await pause(320);
        assert(await e("document.documentElement.scrollWidth<=innerWidth"),'overflow '+width);
        if (width<1024) {
            await click('.mobile-navigation__toggle');
            await pause(300);
            await click('.drawer-tabs button:last-child');
            await click('.service-disclosure summary');
            await pause(250);
            assert(await e("document.querySelector('#service-links a').offsetWidth>0 && document.querySelector('.mobile-navigation__links').scrollWidth<=document.querySelector('.mobile-navigation__links').clientWidth"));
            await click('.mobile-navigation__close');
            await pause(330);
        } else {
            const point=await e("(()=>{const r=document.querySelector('.shell-services').getBoundingClientRect();return {x:r.x+5,y:r.y+10}})()");
            await send('Input.dispatchMouseEvent',{type:'mouseMoved',x:1,y:1});
            await send('Input.dispatchMouseEvent',{type:'mouseMoved',...point});
            await pause(250);
            assert(await e("document.querySelector('.service-disclosure').open && document.querySelector('#service-links').getBoundingClientRect().right<=innerWidth && document.querySelector('.site-header__inner').scrollWidth<=document.querySelector('.site-header__inner').clientWidth"),'desktop '+width);
            const link = await e("(()=>{const r=document.querySelector('#service-links a').getBoundingClientRect();return {x:r.x+20,y:r.y+15}})()");
            await send('Input.dispatchMouseEvent',{type:'mouseMoved',...link});
            await pause(230);
            assert(await e("document.querySelector('.service-disclosure').open"));
            await send('Input.dispatchKeyEvent',{type:'keyDown',key:'Escape',code:'Escape'});
            assert(await e("!document.querySelector('.service-disclosure').open"));
        }
        console.log('PASS',width);
    }
    await click('.service-disclosure summary');
    await pause(220);
    await click('.catalog-menu>summary');
    await until("document.querySelector('.catalog-menu').open && !document.querySelector('.service-disclosure').open");
    await click('.service-disclosure summary');
    await until("!document.querySelector('.catalog-menu').open && document.querySelector('.service-disclosure').open");
    await click('.shell-search-open');
    await until("document.querySelector('.is-searching') && !document.querySelector('.service-disclosure').open");
    await click('.shell-search-close');
    await click('.service-actions [href="/estimate/"]');
    await until("document.querySelector('#estimate-modal').open");
    for (const path of paths) {
        await visit(path);
        assert(await e("document.querySelectorAll('.service-card').length===4 && !!document.querySelector('#service-links [aria-current]')"));
        await click('.service-actions [data-service]');
        await until("document.querySelector('#consultation').open");
        assert.equal(await e("document.querySelector('#consultation [name=service]').value"),path.split('/')[2]);
    }
    assert.deepEqual(browser.errors,[]);
    console.log('PASS estimate and five consultations');
} finally { await browser.close(); }
