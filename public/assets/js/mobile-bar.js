import { createModal } from './modal-dialog.js';
const bar = document.querySelector('.mobile-bar');
const dialog = document.querySelector('#contact-sheet');
const opener = document.querySelector('[data-contact-open]');
const mobile = matchMedia('(max-width: 40rem)');
if (bar) {
    if (location.pathname === '/') bar.querySelector('[data-mobile-home]')?.setAttribute('aria-current', 'page');
    else if (document.querySelector('main')?.matches('.catalog, .product, .search, .commerce')) bar.querySelector('[data-mobile-shop]')?.setAttribute('aria-current', 'location');
    // Reserve body space, but hide the bar while an editable field/keyboard is active.
    const synchronizeKeyboard = () => {
        const editing = document.activeElement?.matches('textarea, select, input:not([type="checkbox"]):not([type="radio"]):not([type="button"]):not([type="submit"])');
        bar.hidden = mobile.matches && editing;
    };
    document.addEventListener('focusin', synchronizeKeyboard);
    document.addEventListener('focusout', () => queueMicrotask(synchronizeKeyboard));
    mobile.addEventListener('change', synchronizeKeyboard);
    synchronizeKeyboard();
}
if (dialog && opener && typeof dialog.showModal === 'function') {
    const modal = createModal(dialog, opener);
    document.querySelector('[data-contact-fallback]').hidden = true;
    opener.hidden = false;
    opener.addEventListener('click', () => {if (mobile.matches) modal.open();});
    document.querySelectorAll('[data-product-contact]').forEach(link => {
        link.setAttribute('aria-haspopup', 'dialog');
        link.addEventListener('click', event => {
            event.preventDefault();
            modal.open(link);
        });
    });
    mobile.addEventListener('change', () => {if (!mobile.matches) modal.close(true, false);});
}
