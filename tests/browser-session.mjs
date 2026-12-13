// Small CDP harness for optional local Chromium tests; no npm/browser dependencies.
import { spawn } from 'node:child_process';
import { mkdir } from 'node:fs/promises';
export async function startBrowser(profile) {
    await mkdir(profile,{recursive:true});
    const child=spawn(process.env.CHROME_BINARY||'C:/Program Files/Google/Chrome/Application/chrome.exe',['--headless=new','--remote-debugging-port=0',`--user-data-dir=${profile}`,'--no-first-run','--disable-extensions','--disable-background-networking','about:blank'],{windowsHide:true});
    let socket;const pending=new Map(),errors=[];let id=0;
    try {
        const endpoint=await new Promise((resolve,reject)=>{let output='';const timer=setTimeout(()=>reject(new Error('Browser startup timeout')),15000);child.on('error',reject);child.stderr.on('data',chunk=>{output+=chunk;const m=output.match(/DevTools listening on (ws:\/\/[^\s]+)/);if(m){clearTimeout(timer);resolve(m[1]);}});});
        const port=new URL(endpoint).port;const targets=await(await fetch(`http://127.0.0.1:${port}/json/list`)).json();socket=new WebSocket(targets.find(t=>t.type==='page').webSocketDebuggerUrl);
        await new Promise((resolve,reject)=>{socket.onopen=resolve;socket.onerror=reject;});
        socket.onmessage=event=>{const message=JSON.parse(event.data);if(message.id){const call=pending.get(message.id);if(call){clearTimeout(call.timer);pending.delete(message.id);message.error?call.reject(new Error('CDP command failed')):call.resolve(message.result);}}if(message.method==='Runtime.exceptionThrown')errors.push('runtime exception');if(message.method==='Runtime.consoleAPICalled'&&message.params.type==='error')errors.push('console error');};
        socket.onclose=()=>{for(const call of pending.values()){clearTimeout(call.timer);call.reject(new Error('Browser closed'));}pending.clear();};
        const send=(method,params={})=>new Promise((resolve,reject)=>{const key=++id;const timer=setTimeout(()=>{pending.delete(key);reject(new Error('CDP timeout'));},20000);pending.set(key,{resolve,reject,timer});socket.send(JSON.stringify({id:key,method,params}));});
        const evaluate=async expression=>{const r=await send('Runtime.evaluate',{expression,awaitPromise:true,returnByValue:true});if(r.exceptionDetails)throw new Error('Browser evaluation failed');return r.result.value;};
        const pause=ms=>new Promise(resolve=>setTimeout(resolve,ms));
        const until=async expression=>{for(let n=0;n<100;n++){if(await evaluate(expression))return;await pause(50);}throw new Error('UI state timeout');};
        await send('Runtime.enable');await send('Page.enable');
        return {send,evaluate,until,pause,errors,close:async()=>{try{await send('Browser.close');}catch{}socket.close();child.kill();}};
    } catch(error) {socket?.close();child.kill();throw error;}
}
