import {startBrowser} from './browser-session.mjs';
import {resolve} from 'node:path';
import assert from 'node:assert/strict';
const browser = await startBrowser(resolve('storage/import/home-contact-'+Date.now()));
const {send, evaluate, until, pause} = browser;
try {
    await send('Page.navigate',{url:'http://127.0.0.1:8145/'});
    await until("document.querySelector('[data-contact-topic]')?.getAttribute('aria-haspopup')==='dialog'");
    for (const width of [320,375,390,768,1440]) {
        await send('Emulation.setDeviceMetricsOverride',{width,height:850,deviceScaleFactor:1,mobile:width<768});
        await pause(150);
        assert(await evaluate('document.documentElement.scrollWidth <= innerWidth'));
        for (const topic of ['Выезд специалиста','Заказать звонок','']) {
            const selector = topic ? '[data-contact-topic="'+topic+'"]' : width<640 ? '[data-contact-open]' : '[data-contact-topic=""]';
            const trigger = 'document.querySelector('+JSON.stringify(selector)+')';
            await evaluate(trigger+'.click()');
            await until("document.querySelector('#contact-sheet').open");
            assert.equal(await evaluate("document.querySelector('#contact-sheet-title').textContent"),topic || 'Связаться с менеджером');
            assert.equal(await evaluate("new URL(document.querySelector('#contact-sheet a[href^=mailto]').href).searchParams.get('subject')"),topic || null);
            await send('Input.dispatchKeyEvent',{type:'keyDown',key:'Escape',code:'Escape',windowsVirtualKeyCode:27});
            await until('document.activeElement === '+trigger+' && !document.querySelector("#contact-sheet").open');
        }
        console.log('PASS',width);
    }
    assert.deepEqual(browser.errors,[]);
} finally { await browser.close(); }
