// Local only. No outbound contact, form submission or changes to settings.
import { startBrowser } from './browser-session.mjs';
import { writeFile } from 'node:fs/promises';
import { execFileSync } from 'node:child_process';
import { resolve } from 'node:path';
import assert from 'node:assert/strict';
const base='http://127.0.0.1:8148';
const profile=resolve('storage/import','mobile-sheet-'+Date.now());
const b=await startBrowser(profile);
const {send,evaluate:e,until,pause}=b;
const q=s=>'document.querySelector('+JSON.stringify(s)+')';
const click=s=>e(q(s)+'.click()');
const size=(width,height=820)=>send('Emulation.setDeviceMetricsOverride',{width,height,deviceScaleFactor:1,mobile:true});
const shot=async name=>writeFile(resolve(profile,name+'.png'),Buffer.from((await send('Page.captureScreenshot',{format:'png'})).data,'base64'));
const trigger='[data-contact-open]';
const open=async()=>{await click(trigger);await until(q('#contact-sheet')+'.open');await pause(400)};
const closed=async()=>{await until('!'+q('#contact-sheet')+'.open && document.activeElement==='+q(trigger));await pause(270)};
const touch=(type,y,x=120)=>send('Input.dispatchTouchEvent',{type:'touch'+type,touchPoints:y?[{x,y}]:[]});
const drag=async(d,cancel=false)=>{
    const y=await e(q('.contact-sheet__heading')+'.getBoundingClientRect().top+12');
    await touch('Start',y);await touch('Move',y+d);await pause(80);await touch(cancel?'Cancel':'End');await pause(390);
};
try {
    await size(390);
    await send('Emulation.setTouchEmulationEnabled',{enabled:true});
    await send('Page.navigate',{url:base+'/shop/'});
    await until(q(trigger)+'?.hasAttribute("aria-expanded")');
    const active='document.querySelector(".mobile-bar [aria-current]")?.textContent.trim()';
    for(const w of [320,360,375,390,412,430,768]){
        await size(w);await pause(320);
        assert.equal(await e(active),'Каталог');
        assert.deepEqual(await e(`Array.from(document.querySelectorAll('.mobile-bar__item'),a=>a.textContent.trim())`),['Главная','Каталог','Услуги','Связь']);
        assert(await e(`document.documentElement.scrollWidth<=innerWidth && [...document.querySelectorAll('.mobile-bar__item')].every(a=>a.offsetWidth>=44 && a.scrollWidth<=a.clientWidth) && document.querySelector('.shell-cart').offsetWidth>=44`));
        if(w===390 || w===768)await shot('bar-'+w);
        await open();
        assert(await e(`(()=>{const p=document.querySelector('.contact-sheet__panel'),r=p.getBoundingClientRect();return r.left>=10 && r.right<=innerWidth-10 && r.bottom<=innerHeight-10 && p.scrollWidth===p.clientWidth && getComputedStyle(document.querySelector('.mobile-bar')).opacity==='0'})()`));
        assert.deepEqual(await e(`Array.from(document.querySelectorAll('.contact-sheet__row'),a=>a.getAttribute('href'))`),['tel:+79493731846','tel:+79493731818','mailto:sale@denors.ru']);
        if([320,360,390,768].includes(w))await shot('sheet-'+w);
        await click('.contact-sheet__close');await closed();
        console.log('PASS',w);
    }
    await size(390);
    await e("scrollTo({top:500,behavior:'instant'})");await pause(250);
    await open();await drag(18);await drag(110,true);assert(await e(q('#contact-sheet')+'.open'));
    await drag(180);await closed();
    await open();await touch('Start',52);await touch('End');await closed();
    await open();await send('Input.dispatchKeyEvent',{type:'keyDown',key:'Escape',code:'Escape',windowsVirtualKeyCode:27});await closed();
    await open();await click('#contact-sheet [data-consultation]');await pause(400);
    assert(await e("document.querySelectorAll('dialog[open]').length===1 && document.querySelector('#consultation').contains(document.activeElement) && document.body.style.position==='fixed'"));
    await shot('manager');await click('.consultation__close');await closed();
    assert.equal(await e('scrollY'),500);
    await size(390,335);await open();
    assert(await e("document.querySelector('.contact-sheet__panel').scrollHeight>document.querySelector('.contact-sheet__panel').clientHeight"));
    await click('.contact-sheet__close');await closed();
    await size(390);
    await click('[data-mobile-services]');await until("location.hash==='#services-title' && !!document.querySelector('#services-title')");
    await until(active+"==='Услуги'");
    await click('[data-mobile-home]');await until(active+"==='Главная'");
    await click('[data-mobile-shop]');await until(active+"==='Каталог'");
    await size(390);
    await open();
    // Render synthetic settings with the real PHP component, without saving or visiting URLs.
    const fixtures=JSON.parse(execFileSync('php',[],{encoding:'utf8',input:String.raw`<?php
        require 'bootstrap/autoload.php';
        $view=new Denors\Support\View(getcwd().'/resources/views');
        $tg=['label'=>'Telegram','href'=>'https://t.me/fixture'];
        $max=['label'=>'MAX','href'=>'https://max.ru/fixture'];
        foreach ([[$tg],[$max],[$tg,$max]] as $links) {
            $result[]=$view->render('components/mobile-bar',['contactChannels'=>new Denors\Support\ContactChannels($links)]);
        }
        echo json_encode($result);`}));
    for (const [i,html] of fixtures.entries()) {
        const widths=await e(`(()=>{
            const channels=new DOMParser().parseFromString(${JSON.stringify(html)},'text/html').querySelector('.contact-sheet__messengers');
            document.querySelector('.contact-sheet__messengers')?.remove();
            document.querySelector('#contact-sheet [data-consultation]').before(channels);
            return [...channels.querySelectorAll('a')].map(a=>a.offsetWidth);
        })()`);
        if(i<2)assert.equal(widths[0],await e(q('.contact-sheet__messengers')+'.offsetWidth'));
        else assert.equal(widths[0],widths[1]);
    }
    await pause(400);await shot('messengers');
    assert.deepEqual(b.errors,[]);
    console.log('PASS swipe, focus, consultation, links, short screen, scroll',profile);
} catch(error){await shot('failure');console.log(profile);throw error}
finally{await b.close()}
