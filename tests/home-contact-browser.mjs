import {startBrowser} from './browser-session.mjs';
import {resolve} from 'node:path';
import assert from 'node:assert/strict';
const browser = await startBrowser(resolve('storage/import/home-contact-'+Date.now()));
const {send, evaluate, until, pause} = browser;
const trigger = 'document.querySelector("a[data-consultation=consultation]")';
const opened = 'document.querySelector("#consultation").open';
try {
    await send('Page.navigate',{url:'http://127.0.0.1:8148/'});
    await until(trigger+'?.hasAttribute("aria-controls")');
    for (const width of [320,360,375,390,430,768,1024,1280,1440,1920]) {
        await send('Emulation.setDeviceMetricsOverride',{width,height:width===320?480:850,deviceScaleFactor:1,mobile:width<768});
        await evaluate(trigger+'.click()');
        await until(opened);
        await pause(450);
        assert(await evaluate('document.documentElement.scrollWidth <= innerWidth && document.querySelectorAll("dialog[open]").length===1'));
        assert(await evaluate('Array.from(document.querySelectorAll(".consultation__panel")).every(p=>p.scrollWidth<=p.clientWidth && p.getBoundingClientRect().bottom<=innerHeight+1)'));
        assert(await evaluate('parseFloat(getComputedStyle(document.querySelector("#consult-phone")).fontSize)>=16'));
        await send('Input.dispatchKeyEvent',{type:'keyDown',key:'Escape',code:'Escape',windowsVirtualKeyCode:27});
        await until('document.activeElement === '+trigger+' && !'+opened);
        console.log('PASS',width);
    }
    await evaluate('document.querySelector("[data-consultation=callback]").click()');
    await until(opened);
    await evaluate('document.querySelector("#consultation form").requestSubmit()');
    await until('document.querySelector("#consultation [aria-invalid]")!==null');
    await evaluate('document.querySelector(".consultation__close").click()');
    await until('!'+opened);
    assert.deepEqual(browser.errors,[]);
} finally { await browser.close(); }
