import { createModal } from './modal-dialog.js';
const header = document.querySelector('.site-header');
const utility = document.querySelector('.site-utility');
if (header && utility) {
    for (const link of utility.querySelectorAll('nav a')) {
        if (link.pathname === location.pathname) link.setAttribute('aria-current','page');
    }
    if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver(([entry]) => {
            header.classList.toggle('is-stuck', !entry.isIntersecting && entry.boundingClientRect.bottom <= 0);
        });
        observer.observe(utility);
    }
}

const dialog = document.querySelector('#mobile-menu');
const opener = document.querySelector('[aria-controls="mobile-menu"]');
const nav = document.querySelector('.site-header__nav');
if (dialog && opener && nav && typeof dialog.showModal === 'function') {
    const mobile = matchMedia('(max-width: 1023px)');
    const modal = createModal(dialog, opener, 270, dialog.querySelector('.mobile-navigation__panel'));
    const catalog = nav.querySelector('.catalog-menu');
    const sections = nav.querySelector('#header-sections');
    const tabs = dialog.querySelectorAll('.drawer-tabs button');
    const links = dialog.querySelector('.mobile-navigation__links');
    function showTab(button) {
        tabs.forEach(tab => tab.setAttribute('aria-pressed', String(tab === button)));
        const shopping = button === tabs[0];
        if (catalog) catalog.hidden = !shopping;
        sections.hidden = !!catalog && shopping;
        links.scrollTop = 0;
    }
    tabs.forEach(tab => tab.addEventListener('click', () => showTab(tab)));
    dialog.addEventListener('click', event => {
        const link = event.target.closest('a');
        if (link && link.hash) modal.close(true, false);
    });
    const slot = document.createComment('navigation');
    nav.before(slot);
    opener.addEventListener('click', () => {if (mobile.matches) modal.open();});
    const synchronize = () => {
        const focused = dialog.contains(document.activeElement) || document.activeElement === opener;
        modal.close(true, false);
        if (mobile.matches) {
            links.prepend(nav);
            if (catalog) catalog.open = true;
            showTab(tabs[0]);
            opener.hidden = false;
        } else {
            if (catalog) catalog.open = catalog.hidden = false;
            sections.hidden = false;
            slot.after(nav); opener.hidden = true;
            if (focused) nav.querySelector('a')?.focus({preventScroll: true});
        }
    };
    for (const link of sections.querySelectorAll('a')) {
        if (!link.hash && link.pathname === location.pathname) link.setAttribute('aria-current', 'page');
    }
    mobile.addEventListener('change', synchronize);
    synchronize();
}
