const form = document.querySelector('.catalog-form');
if (form && form.querySelector('[name=editor_form]')) initEditor();

function initEditor() {
    const field = name => form.elements.namedItem(name);
    const panels = [...form.querySelectorAll('[data-panel]')];
    const tabs = form.querySelector('.editor-tabs');
    function show(panel) {
        panels.forEach((section,i) => {
            section.hidden = section !== panel;
            tabs.children[i].setAttribute('aria-pressed',String(panel===section));
        });
    }
    for (const panel of panels) {
        const tab = document.createElement('button');
        tab.type = 'button';
        tab.textContent = panel.dataset.panel;
        tab.onclick = () => show(panel);
        tabs.append(tab);
    }
    show(form.querySelector('[aria-invalid=true]')?.closest('[data-panel]') || panels[0]);
    form.addEventListener('invalid', event => show(event.target.closest('[data-panel]') || panels[0]), true);
    const slug = field('slug');
    if (slug) {
        const map = new Map([...('абвгдеёжзийклмнопрстуфхцчшщъыьэюя')].map((letter,i) =>
            [letter,'a b v g d e e zh z i y k l m n o p r s t u f kh ts ch sh shch  y  e yu ya'.split(' ')[i]]));
        let manual = !!slug.value;
        slug.oninput = () => { manual = !!slug.value; };
        field('name').oninput = () => {
            if (!manual) slug.value = [...field('name').value.toLowerCase()].map(c=>map.get(c)??c).join('')
                .replace(/[^a-z0-9]+/g,'-').replace(/^-|-$/g,'');
        };
    } else {
        const copy = form.querySelector('[data-copy]');
        const url = new URL(copy.dataset.copy,location.origin).href;
        form.querySelector('[data-canonical]').value = url;
        copy.onclick = async () => {
            await navigator.clipboard.writeText(url);
            copy.textContent = 'Скопировано';
        };
    }
    if (form.querySelector('fieldset').disabled) return;
    let dirty = false;
    form.addEventListener('input',()=>{ dirty=true; });
    window.addEventListener('beforeunload',event=>{
        if (dirty) { event.preventDefault(); event.returnValue=''; }
    });
    const {box,source}=initRichText(()=>{ dirty=true; });
    const primary=field('primary');
    const attrSearch=form.querySelector('[data-attr-search]');
    function rankOptions() {
        const scope=primary.selectedOptions[0]?.dataset.ancestors?.split(' ') || [];
        const needle=attrSearch.value.trim().toLowerCase();
        for (const select of form.querySelectorAll('.attr-row select:first-child')) {
            const selected=select.value;
            const options=[...select.options].slice(1);
            for (const option of options) {
                const keys=option.dataset.categories;
                option.rank=!keys?1:keys.split(' ').some(k=>scope.includes(k))?0:2;
                option.hidden=option.value!==selected && !option.text.toLowerCase().includes(needle);
            }
            select.append(...options.sort((a,b)=>a.rank-b.rank));
            select.value=selected;
        }
    }
    function valueControl(row,initial) {
        const select=row.querySelector('select');
        const option=select.selectedOptions[0];
        const kind=option.dataset.kind;
        const custom=row.querySelector('input[name$="[name]"]');
        custom.hidden=custom.disabled=!!select.value;
        const old=row.querySelector('[name*="[value]"]');
        let control;
        if (['boolean','select','multi'].includes(kind)) {
            control=document.createElement('select');
            control.multiple=kind==='multi';
            const values=kind==='boolean'?['Да','Нет']:JSON.parse(option.dataset.values);
            const selected=Array.isArray(initial)?initial:[typeof initial==='boolean'?(initial?'Да':'Нет'):initial];
            if (!control.multiple) control.add(new Option('Выберите значение',''));
            for (const v of values) control.add(new Option(v,v,false,selected.includes(v)));
        } else {
            control=document.createElement('input');
            control.placeholder=option.dataset.unit||'Значение';
            if (kind==='number') control.inputMode='decimal';
            control.value=initial;
        }
        control.name=old.name.replace(/\[\]$/,'')+(kind==='multi'?'[]':'');
        control.setAttribute('aria-label','Значение');
        old.replaceWith(control);
        select.onchange=()=>valueControl(row,'');
    }
    const add=form.querySelector('[data-add]');
    const template=form.querySelector('.attr-row').cloneNode(true);
    for (const row of form.querySelectorAll('.attr-row')) valueControl(row,JSON.parse(row.dataset.initial));
    primary.addEventListener('change',rankOptions);
    attrSearch.oninput=rankOptions;
    rankOptions();
    function numberRows() {
        form.querySelectorAll('.attr-row').forEach((row,i)=>{
            row.querySelectorAll('[name]').forEach(input=>input.name=input.name.replace(/\[\d+\]/,'['+i+']'));
        });
    }
    add.onclick=()=>{
        const row=template.cloneNode(true);
        row.querySelectorAll('input,select').forEach(input=>input.value='');
        add.before(row);
        valueControl(row,'');
        rankOptions();
        numberRows();
        row.querySelector('select').focus();
    };
    form.addEventListener('click',event=>{
        const row=event.target.closest('.attr-row');
        if (!row || !event.target.matches('button')) return;
        if(event.target.hasAttribute('data-remove')) row.remove();
        if(event.target.hasAttribute('data-up') && row.previousElementSibling.matches('.attr-row')) row.previousElementSibling.before(row);
        if(event.target.hasAttribute('data-down') && row.nextElementSibling.matches('.attr-row')) row.nextElementSibling.after(row);
        dirty=true;
        numberRows();
    });
    const original=box.innerHTML;
    const snippet=form.querySelector('.search-snippet');
    function previewSeo() {
        snippet.querySelector('small').textContent=form.querySelector('[data-canonical]').value;
        for (const [name,selector,min,max] of [['manual_title','strong',50,60],['manual_description','span',120,160]]) {
            const input=field(name);
            const text=(snippet.dataset.fixed==='1'?'':input.value.trim()) || input.placeholder;
            const length=[...text].length;
            input.nextElementSibling.textContent=length+' символов · ориентир '+min+'–'+max;
            snippet.querySelector(selector).textContent=text;
        }
    }
    previewSeo();
    form.querySelector('[data-panel="SEO"]').addEventListener('input',previewSeo);
    form.querySelector('[data-auto-seo]').onclick=()=>{
        for (const prefix of ['manual','og','twitter']) {
            for (const key of ['title','description','image']) {
                const input=field(prefix+'_'+key);
                if (input) input.value='';
            }
        }
        dirty=true;
        previewSeo();
    };
    for (const picker of form.querySelectorAll('.link-picker')) initPicker(picker);
    form.onsubmit=()=>{
        if (box.innerHTML!==original) source.value=box.innerHTML;
        dirty=false;
    };
}

function initPicker(picker) {
    const search=picker.querySelector('[type=search]');
    const value=picker.querySelector('[type=hidden]');
    const results=picker.querySelector('.link-results');
    const chosen=picker.querySelector('.link-selected');
    let timer, request;
    function clear() {
        clearTimeout(timer);
        request?.abort();
        results.replaceChildren();
    }
    function sync() {
        value.value=Array.from(chosen.querySelectorAll("[data-id]"),button=>button.dataset.id).join(',');
        value.dispatchEvent(new Event('input',{bubbles:true}));
        search.value='';
        clear();
        search.focus();
    }
    function addControls(button) {
        const row=document.createElement('div');
        row.className='link-row';
        button.replaceWith(row);
        row.append(button);
        button.onclick=()=>{ row.remove(); sync(); };
        for (const [label,up] of [['Выше',true],['Ниже',false]]) {
            const move=document.createElement('button');
            move.type='button';
            move.textContent=label;
            move.onclick=()=>{
                const sibling=up?row.previousElementSibling:row.nextElementSibling;
                if (!sibling) return;
                if (up) sibling.before(row);
                else sibling.after(row);
                sync();
                move.focus();
            };
            row.append(move);
        }
    }
    chosen.querySelectorAll('[data-id]').forEach(addControls);
    search.onkeydown=event=>{
        if (event.key==='Escape') clear();
        if (event.key==='Enter') {
            event.preventDefault();
            results.querySelector('button')?.click();
        }
    };
    search.oninput=()=>{
        clear();
        const term=search.value.trim();
        if (term.length<2) return;
        timer=setTimeout(async()=>{
            request=new AbortController();
            const {signal}=request;
            const url=new URL(form.action);
            url.searchParams.set('lookup',term);
            results.textContent='Поиск…';
            try {
                const response=await fetch(url,{signal,redirect:'error'});
                if (!response.ok) throw new Error();
                const rows=await response.json();
                if (signal.aborted) return;
                results.replaceChildren();
                for (const item of rows) {
                    const added=value.value.split(',').includes(String(item.id));
                    const button=document.createElement('button');
                    button.type='button';
                    button.dataset.id=item.id;
                    const photo=new Image(40,40);
                    photo.alt='';
                    photo.src=item.image;
                    const label=document.createElement('span');
                    label.textContent=[item.name,item.sku,item.price,item.stock].filter(Boolean).join(' · ');
                    button.disabled=added;
                    button.append(photo,label,added?'Уже добавлен':'Добавить');
                    button.onclick=()=>{
                        button.onclick=null;
                        button.lastChild.textContent='Убрать';
                        chosen.append(button);
                        addControls(button);
                        sync();
                    };
                    results.append(button);
                }
                if (!results.childElementCount) results.textContent='Нет новых совпадений';
            } catch {
                if (!signal.aborted) results.textContent='Не удалось выполнить поиск. Повторите запрос.';
            }
        },280);
    };
}

function initRichText(changed) {
    const box = form.querySelector('.rich-box');
    const source = form.elements.rich_html;
    box.contentEditable = 'true';
    box.hidden = form.querySelector('.rich-tools').hidden = false;
    source.parentElement.hidden = true;
    function sync() {
        changed();
        source.value=box.innerHTML;
    }
    box.oninput=sync;
    box.ondrop=event=>event.preventDefault();
    box.onpaste=event=>{
        event.preventDefault();
        document.execCommand('insertText',false,event.clipboardData.getData('text/plain'));
    };
    document.execCommand('defaultParagraphSeparator',false,'p');
    form.querySelector('.rich-tools').onmousedown=event=>event.preventDefault();
    form.querySelector('.rich-tools').onclick=event=>{
        const cmd=event.target.dataset.format;
        if (!cmd) return;
        box.focus();
        const selection=getSelection();
        if (!box.contains(selection.anchorNode)) return;
        if (cmd==='createLink') {
            const node=selection.anchorNode;
            const old=(node.parentElement?.closest('a')||node.closest?.('a'));
            const href=prompt('Адрес ссылки',old?.getAttribute('href')||'/')?.trim();
            if (!href || !/^(?:https?:\/\/|\/(?!\/)|#)/i.test(href) || /[\s\\]/.test(href)) return;
            const link=document.createElement('a');
            link.href=href;
            link.textContent=prompt('Текст ссылки',old?.textContent||selection.toString()||href);
            if (!link.textContent) return;
            if (confirm('Открывать в новой вкладке?')) { link.target='_blank';link.rel='noopener noreferrer'; }
            if (old) { const range=document.createRange();range.selectNode(old);selection.removeAllRanges();selection.addRange(range); }
            document.execCommand('insertHTML',false,link.outerHTML);
        } else if (cmd==='insertTable') {
            document.execCommand('insertHTML',false,'<table><tbody><tr><th>Название</th><th>Значение</th></tr><tr><td>…</td><td>…</td></tr></tbody></table><p><br></p>');
        } else if (['p','h2','h3','h4','blockquote'].includes(cmd)) document.execCommand('formatBlock',false,cmd);
        else document.execCommand(cmd);
        sync();
    };
    return {box,source};
}

if (form?.querySelector('[name=category_form]') && !form.querySelector('fieldset').disabled) {
    let dirty=false;
    const {box,source}=initRichText(()=>{ dirty=true; });
    const original=box.innerHTML;
    form.addEventListener('input',()=>{ dirty=true; });
    window.addEventListener('beforeunload',event=>{
        if (dirty) {event.preventDefault();event.returnValue='';}
    });
    form.addEventListener('submit',()=>{
        if (box.innerHTML!==original) source.value=box.innerHTML;
        dirty=false;
    });
}
