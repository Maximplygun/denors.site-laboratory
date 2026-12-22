import { createModal } from './modal-dialog.js';
const dialog = document.querySelector('#mobile-menu');
const opener = document.querySelector('[aria-controls="mobile-menu"]');
const nav = document.querySelector('.site-header__nav');
if (dialog && opener && nav && typeof dialog.showModal === 'function') {
    const mobile = matchMedia('(max-width: 1023px)');
    const modal = createModal(dialog, opener);
    const catalog = nav.querySelector('.catalog-menu');
    const sections = nav.querySelector('#header-sections');
    const more = nav.querySelector('.shell-more');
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
            more.open = true;
            showTab(tabs[0]);
            opener.hidden = false;
        } else {
            if (catalog) catalog.open = catalog.hidden = false;
            sections.hidden = more.open = false;
            slot.after(nav); opener.hidden = true;
            if (focused) nav.querySelector('a')?.focus({preventScroll: true});
        }
    };
    more.addEventListener('keydown', event => {
        if (!mobile.matches && event.key === 'Escape') {
            more.open = false;
            more.querySelector('summary').focus();
        }
    });
    const dismiss = event => {
        if (!mobile.matches && !more.contains(event.target)) more.open = false;
    };
    document.addEventListener('click', dismiss);
    document.addEventListener('focusin', dismiss);
    if (location.pathname === '/') nav.querySelector('a[href="/"]')?.setAttribute('aria-current', 'page');
    mobile.addEventListener('change', synchronize);
    synchronize();
}
