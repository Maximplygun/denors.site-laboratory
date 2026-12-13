import { createModal } from './modal-dialog.js';

document.documentElement.classList.add('admin-enhanced');
const sidebar=document.querySelector('#admin-sidebar');
if(sidebar){
    const wide=matchMedia('(min-width: 64rem)'),drawer=document.querySelector('#admin-drawer');
    const desktop=document.querySelector('#admin-sidebar-host'),mobile=document.querySelector('#admin-mobile-sidebar-host');
    const triggers=[...document.querySelectorAll('[data-admin-menu]')];
    const modal=createModal(drawer,triggers[0]);
    const key='denors-admin-sidebar';let compact=false;
    try{compact=localStorage.getItem(key)==='compact';}catch{}
    const sync=()=>{
        modal.close(true,false);(wide.matches?desktop:mobile).append(sidebar);
        document.body.classList.toggle('admin-compact',wide.matches&&compact);
        triggers.forEach(button=>button.setAttribute('aria-expanded',wide.matches?String(!compact):'false'));
    };
    const save=()=>{try{localStorage.setItem(key,compact?'compact':'expanded');}catch{}};
    triggers.forEach(button=>button.addEventListener('click',()=>{
        if(wide.matches){compact=!compact;save();sync();}
        else {modal.open(button);triggers.forEach(t=>t.setAttribute('aria-expanded','true'));}
    }));
    drawer.addEventListener('close',()=>{if(!wide.matches)triggers.forEach(t=>t.setAttribute('aria-expanded','false'));});
    sidebar.querySelectorAll('details').forEach(group=>{
        const summary=group.querySelector('summary');
        group.addEventListener('toggle',()=>summary.setAttribute('aria-expanded',String(group.open)));
        summary.addEventListener('click',()=>{if(wide.matches&&compact){compact=false;save();document.body.classList.remove('admin-compact');triggers.forEach(t=>t.setAttribute('aria-expanded','true'));}});
    });
    wide.addEventListener('change',sync);sync();
    const keyboard=()=>{const typing=document.activeElement?.matches('input:not([type="checkbox"]),textarea,select');const squeezed=window.visualViewport&&window.visualViewport.height<innerHeight*.8;document.body.classList.toggle('admin-typing',!wide.matches&&Boolean(typing||squeezed));};
    document.addEventListener('focusin',keyboard);document.addEventListener('focusout',()=>requestAnimationFrame(keyboard));window.visualViewport?.addEventListener('resize',keyboard);
    wide.addEventListener('change',keyboard);window.addEventListener('resize',keyboard);keyboard();
}
document.querySelectorAll('.admin-profile,.admin-create').forEach(details=>{
    details.addEventListener('keydown',event=>{if(event.key==='Escape'){details.open=false;details.querySelector('summary').focus();}});
    document.addEventListener('click',event=>{if(!details.contains(event.target))details.open=false;});
});
const login=document.querySelector('[data-admin-login]');
if(login){
    const toggle=login.querySelector('[data-password-toggle]'),password=login.querySelector('#password');toggle.hidden=false;
    toggle.addEventListener('click',()=>{const show=password.type==='password';password.type=show?'text':'password';toggle.textContent=show?'Скрыть':'Показать';toggle.setAttribute('aria-label',show?'Скрыть пароль':'Показать пароль');toggle.setAttribute('aria-pressed',String(show));});
    let sending=false;
    login.addEventListener('submit',event=>{if(sending){event.preventDefault();return;}sending=true;login.querySelector('[data-login-submit]').disabled=true;login.querySelector('[role="status"]').textContent='Выполняется вход…';});
    window.addEventListener('pageshow',()=>{sending=false;login.querySelector('[data-login-submit]').disabled=false;login.querySelector('[role="status"]').textContent='';});
}
document.querySelectorAll('#admin-main form.catalog-form').forEach(form=>{
    const buttons=[...form.querySelectorAll('button:not([type="button"])')];if(!buttons.length)return;
    const actions=document.createElement('div');actions.className='admin-form-actions';buttons.forEach(button=>actions.append(button));
    const back=document.createElement('a');back.textContent='Назад к списку';back.className='admin-button admin-secondary';
    const url=new URL(form.action,location.href);url.searchParams.delete('id');url.searchParams.delete('key');url.searchParams.delete('new');back.href=url.pathname+url.search;actions.append(back);form.append(actions);
    form.addEventListener('submit',event=>{if(event.submitter?.value==='unpublish'&&!confirm('Вернуть исходную версию или скрыть материал? Черновик и история сохранятся.'))event.preventDefault();});
});
