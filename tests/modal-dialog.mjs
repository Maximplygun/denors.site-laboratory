// Logic regression tests, not a substitute for real browser/device accessibility testing.
import assert from 'node:assert/strict';
const {createModal} = await import('../public/assets/js/modal-dialog.js');
const motion = {matches:false};
globalThis.matchMedia = () => motion;
globalThis.innerWidth = 1000;
globalThis.window = new EventTarget();
window.scrollY = 350; window.scrollTo = (_x,y) => {window.scrollY=y;};
globalThis.document = {body:{style:{position:'',top:'',left:'',width:'',paddingRight:'4px'}},documentElement:{clientWidth:985},activeElement:null};
globalThis.getComputedStyle = () => ({paddingRight:'4px'});
globalThis.requestAnimationFrame = fn => setTimeout(fn,0);
globalThis.cancelAnimationFrame = clearTimeout;
class Node extends EventTarget {
    hidden=false; attributes={}; focused=0;
    setAttribute(k,v){this.attributes[k]=v;}
    focus(){document.activeElement=this;this.focused++;}
    getClientRects(){return [{}];}
}
globalThis.Element=Node;
class Dialog extends Node {
    open=false; closeButton=new Node(); first=new Node(); last=new Node(); classes=new Set();
    classList={add:x=>this.classes.add(x),remove:x=>this.classes.delete(x)};
    querySelector(){return this.closeButton;}
    querySelectorAll(){return [this.first,this.last];}
    getBoundingClientRect(){return {};}
    showModal(){this.open=true;this.closeButton.focus();}
    close(){this.open=false;queueMicrotask(()=>this.dispatchEvent(new Event('close')));}
}
let checks=0;
const check=(condition,label)=>{assert.ok(condition,label);checks++;};
const opener=new Node(), dialog=new Dialog(), first=createModal(dialog,opener);
first.open();
check(dialog.open&&document.body.style.position==='fixed','modal locks background');
check(document.body.style.paddingRight==='19px','scrollbar compensation includes old padding');
check(opener.attributes['aria-expanded']==='true','opener expanded');
first.open();
first.close(true);await Promise.resolve();
check(!dialog.open&&document.body.style.position==='','immediate close unlocks');
check(window.scrollY===350&&document.body.style.paddingRight==='4px','scroll and inline styles restored');
check(document.activeElement===opener,'focus restored to opener');
first.open();
const escape=new Event('cancel',{cancelable:true});dialog.dispatchEvent(escape);
check(escape.defaultPrevented,'Escape handled without native premature close');
await new Promise(resolve=>setTimeout(resolve,240));
check(!dialog.open&&opener.attributes['aria-expanded']==='false','animated Escape close completed');
first.open();
dialog.last.focus();const tab=new Event('keydown',{cancelable:true});Object.defineProperty(tab,'key',{value:'Tab'});dialog.dispatchEvent(tab);
check(document.activeElement===dialog.first&&tab.defaultPrevented,'Tab loops within panel');
dialog.first.focus();const back=new Event('keydown',{cancelable:true});Object.defineProperties(back,{key:{value:'Tab'},shiftKey:{value:true}});dialog.dispatchEvent(back);
check(document.activeElement===dialog.last&&back.defaultPrevented,'Shift+Tab loops backwards');
const secondDialog=new Dialog(),secondOpener=new Node(),second=createModal(secondDialog,secondOpener);
second.open();await Promise.resolve();
check(!dialog.open&&secondDialog.open,'only one active modal');
check(document.body.style.position==='fixed','switching modals preserves a single lock');
motion.matches=true;second.close();await Promise.resolve();
check(!secondDialog.open&&document.body.style.position==='','reduced motion closes synchronously');
first.open();dialog.close();await Promise.resolve();
check(document.body.style.position==='','native/programmatic close also unlocks');
first.open();window.dispatchEvent(new Event('pagehide'));await Promise.resolve();
check(!dialog.open&&document.body.style.position==='','navigation clears modal state');
console.log(`PASS: ${checks} modal focus/scroll/reentrancy logic checks.`);
