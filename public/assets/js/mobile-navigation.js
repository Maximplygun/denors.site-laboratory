import { createModal } from './modal-dialog.js';
const dialog = document.querySelector('#mobile-menu');
const opener = document.querySelector('[aria-controls="mobile-menu"]');
const nav = document.querySelector('.site-header__nav');
if (dialog && opener && nav && typeof dialog.showModal === 'function') {
    const mobile = matchMedia('(max-width: 40rem)');
    const modal = createModal(dialog, opener);
    const slot = document.createComment('navigation');
    nav.before(slot);
    opener.addEventListener('click', () => {if (mobile.matches) modal.open();});
    const synchronize = () => {
        const focused = dialog.contains(document.activeElement) || document.activeElement === opener;
        modal.close(true, false);
        if (mobile.matches) {
            dialog.querySelector('.mobile-navigation__links').append(nav);
            opener.hidden = false;
        } else {
            slot.after(nav); opener.hidden = true;
            if (focused) nav.querySelector('a')?.focus({preventScroll: true});
        }
    };
    if (location.pathname === '/') nav.querySelector('a[href="/"]')?.setAttribute('aria-current', 'page');
    mobile.addEventListener('change', synchronize);
    synchronize();
}
