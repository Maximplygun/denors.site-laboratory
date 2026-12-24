import { createModal } from './modal-dialog.js';
const panel=document.querySelector('#catalog-filter-panel'),dialog=document.querySelector('#catalog-filter-dialog'),trigger=document.querySelector('[data-catalog-filters]');
if(panel&&dialog&&trigger&&typeof dialog.showModal==='function'){
    document.documentElement.classList.add('catalog-enhanced');
    const wide=matchMedia('(min-width:64rem)'),desktop=document.querySelector('#catalog-filter-desktop'),mobile=document.querySelector('#catalog-filter-mobile');
    const modal=createModal(dialog,trigger);
    const sort=document.querySelector('#catalog-sort');
    const sync=()=>{modal.close(true,false);(wide.matches?desktop:mobile).append(panel);if(sort)(wide.matches?document.querySelector('#catalog-sort-desktop'):document.querySelector('#catalog-sort-mobile')).append(sort);trigger.hidden=wide.matches;};
    trigger.addEventListener('click',()=>modal.open());wide.addEventListener('change',sync);sync();
    sort?.querySelector('select').addEventListener('change',event=>{if(wide.matches)event.target.form.requestSubmit();});
}


if ('IntersectionObserver' in window && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
    const observer = new IntersectionObserver(entries => {
        for (const {target, isIntersecting} of entries) {
            if (!isIntersecting) continue;
            target.classList.add('is-visible');
            observer.unobserve(target);
        }
    });
    document.querySelectorAll('.catalog-art, .catalog-building').forEach(art => observer.observe(art));
}
