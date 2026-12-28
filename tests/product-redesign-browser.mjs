import {startBrowser} from './browser-session.mjs';
import {resolve} from 'node:path';
import {writeFile} from 'node:fs/promises';
const b=await startBrowser(resolve('storage/import/product-check-'+Date.now()));
const {evaluate:e,send,until,pause}=b;
const click=s=>e("document.querySelector('"+s+"').click()");
const check=async(expr,label)=>{if(!await e(expr))throw Error(label)};
try{
 await send('Page.navigate',{url:'http://127.0.0.1:8148/product/kontroller-stemax-fx210/'});
 await until("document.readyState==='complete' && document.querySelector('.product-order')");
 for(const width of [320,360,375,390,430,768,1024,1280,1440,1920]){
  await send('Emulation.setDeviceMetricsOverride',{width,height:900,deviceScaleFactor:1,mobile:width<768});
  await pause(160);
  await check("document.documentElement.scrollWidth<=innerWidth && document.querySelectorAll('h1').length===1 && [...document.querySelectorAll('.product-order button,.product-related button')].every(x=>x.scrollWidth<=x.clientWidth+1)",'layout '+width);
  if([390,1440].includes(width)){
   await e("document.querySelector('.product-related').scrollIntoView()");
   await pause(450);
   await e("scrollTo(0,0)");
   await pause(350);
   const shot=await send('Page.captureScreenshot',{format:'png',captureBeyondViewport:true});
   await writeFile('storage/import/product-'+width+'.png',Buffer.from(shot.data,'base64'));
  }
 }
 console.log('PASS layout 10 widths');
 await e("document.querySelector('.product-info>div').style.minHeight='2100px';document.querySelector('.product-info').scrollIntoView();");
 await pause(500);
 await check("getComputedStyle(document.querySelector('.product-help')).position==='sticky'",'long description sticky');
 await e("window.scrollBy(0,420)");
 await pause(500);
 await check("Math.abs(document.querySelector('.product-help').getBoundingClientRect().top-104)<2",'sticky offset');
 await e("document.querySelector('.product-related').scrollIntoView()");
 await pause(450);
 await check("document.querySelector('.product-help').getBoundingClientRect().bottom<=document.querySelector('.product-related').getBoundingClientRect().top",'stops at recommendations');
 for (const [width,height] of [[1280,380],[390,840]]) {
   await send('Emulation.setDeviceMetricsOverride',{width,height,deviceScaleFactor:1,mobile:width<768});
   await pause(250);
   await check("getComputedStyle(document.querySelector('.product-help')).position!=='sticky'",'small viewport fallback');
 }
 await send('Emulation.setDeviceMetricsOverride',{width:1440,height:900,deviceScaleFactor:1,mobile:false});
 await e("document.querySelector('.product-info>div').style.minHeight='';scrollTo(0,0)");
 await pause(500);
 console.log('PASS sticky and responsive fallback');
 await check("document.querySelectorAll('.product-related article').length===4 && !document.querySelector('.product-thumbs') && [...document.querySelectorAll('.product-related h3 a')].every(a=>a.pathname!==location.pathname)",'related');
 await click('.product-zoom');await until("document.querySelector('.product-viewer').open");
 await send('Input.dispatchKeyEvent',{type:'keyDown',key:'Escape',code:'Escape',windowsVirtualKeyCode:27});await pause(300);
 await check("!document.querySelector('.product-viewer').open",'escape');
 await click('.product-consult');await until("document.querySelector('#consultation').open");
 await click('.consultation__close');await pause(300);
 await click('[data-quantity="1"]');await click('[data-quantity="1"]');
 await click('.product-order [formaction="/cart/"]');
 await until("document.querySelector('.shell-cart b').textContent==='3'");
 await click('.product-order [formaction="/estimate/"]');
 await until("document.querySelector('#estimate-modal[open] [name=quantity]')?.value==='3'");
 await click('#estimate-modal [data-modal-close]');await pause(360);
 await click('[data-quantity="1"]');await click('.product-order [formaction="/estimate/"]');await pause(750);
 await check("document.querySelector('#estimate-modal[open] [name=quantity]').value==='3' && document.querySelector('.shell-cart b').textContent==='3'",'repeat');
 console.log('PASS zoom Escape, contacts, cart, estimate, repeat; errors',b.errors);
 await send('Page.navigate',{url:'http://127.0.0.1:8141/__product-preview/'});
 await until("document.readyState==='complete' && document.querySelectorAll('.product-thumbs:not([hidden]) button').length===2");
 await pause(250); await click('.product-thumbs button:last-child'); await pause(500); await click('.product-zoom'); await pause(200);
 await check("document.querySelector('.product-viewer img').alt.endsWith('2')",'photo2');
 await send('Input.dispatchKeyEvent',{type:'keyDown',key:'ArrowLeft',code:'ArrowLeft',windowsVirtualKeyCode:37});
 await check("document.querySelector('.product-viewer img').alt.endsWith('1')",'photo1');
 await send('Page.navigate',{url:'http://127.0.0.1:8141/__product-preview/?empty'});
 await until("document.querySelector('.product__image-empty') && !document.querySelector('.product-zoom')");
 console.log('PASS multi-photo, keyboard, empty',b.errors);
 if(b.errors.length) throw Error(JSON.stringify(b.errors));
}finally{await b.close()}
