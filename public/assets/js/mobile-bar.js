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
    const title = dialog.querySelector('#contact-sheet-title');
    const note = dialog.querySelector('.muted');
    const email = dialog.querySelector('a[href^="mailto:"]');
    const original = {title:title.textContent, note:note.textContent, email:email?.href};
    const showContacts = trigger => {
        const topic = trigger.dataset.contactTopic;
        title.textContent = topic || original.title;
        if (email) email.href = topic && trigger.protocol === 'mailto:' ? trigger.href : original.email;
        note.textContent = topic
            ? 'Свяжитесь с менеджером и укажите номер для ответа.' + (email ? ' Если выберете почту, отправьте письмо в почтовом приложении.' : '')
            : original.note;
        modal.open(trigger);
    };
    opener.addEventListener('click', () => {if (mobile.matches) showContacts(opener);});
    document.querySelectorAll('[data-product-contact], [data-contact-topic]').forEach(link => {
        link.setAttribute('aria-haspopup', 'dialog');
        link.addEventListener('click', event => {
            event.preventDefault();
            showContacts(link);
        });
    });
    mobile.addEventListener('change', () => {if (!mobile.matches) modal.close(true, false);});
}
