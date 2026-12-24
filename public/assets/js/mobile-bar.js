import { createModal } from './modal-dialog.js';

const bar = document.querySelector('.mobile-bar');
const dialog = document.querySelector('#contact-sheet');
const opener = bar?.querySelector('[data-contact-open]');
const mobile = matchMedia('(max-width:768px)');

if (bar) {
    const home = bar.querySelector('[data-mobile-home]');
    const shop = bar.querySelector('[data-mobile-shop]');
    const services = bar.querySelector('[data-mobile-services]');
    function markSection() {
        for (const link of bar.querySelectorAll('[aria-current]')) link.removeAttribute('aria-current');
        if (dialog?.open) return;
        const {pathname, hash} = location;
        const servicePage = services.hash
            ? pathname === services.pathname && hash === services.hash && hash !== '#site-contacts'
            : pathname === services.pathname || pathname.startsWith(services.pathname.replace(/\/$/, '') + '/');
        if (servicePage) services.setAttribute('aria-current', hash ? 'location' : 'page');
        else if (pathname === '/') home.setAttribute('aria-current','page');
        else if (document.querySelector('main:is(.catalog,.product,.search)')) {
            shop?.setAttribute('aria-current',pathname === shop.pathname ? 'page' : 'location');
        }
    }
    markSection();
    window.addEventListener('hashchange',markSection);
    dialog?.addEventListener('close',markSection);

    const synchronizeKeyboard = () => {
        const editing = document.activeElement?.matches('textarea, select, input:not([type="checkbox"]):not([type="radio"]):not([type="button"]):not([type="submit"])');
        bar.hidden = mobile.matches && editing;
    };
    document.addEventListener('focusin', synchronizeKeyboard);
    document.addEventListener('focusout', () => queueMicrotask(synchronizeKeyboard));
    mobile.addEventListener('change', synchronizeKeyboard);
    synchronizeKeyboard();

    if (dialog && opener && typeof dialog.showModal === 'function') {
        const panel = dialog.querySelector('.contact-sheet__panel');
        const heading = dialog.querySelector('.contact-sheet__heading');
        const modal = createModal(dialog, opener, 220, panel);
        opener.setAttribute('role','button');
        opener.setAttribute('aria-haspopup','dialog');
        opener.setAttribute('aria-controls',dialog.id);
        opener.setAttribute('aria-expanded','false');
        opener.addEventListener('keydown', event => {
            if (event.key === ' ') {
                event.preventDefault();
                if (!event.repeat) opener.click();
            }
        });
        opener.addEventListener('click', event => {
            if (!mobile.matches) return;
            event.preventDefault();
            modal.open(opener);
            panel.scrollTop = 0;
            markSection();
        });
        mobile.addEventListener('change', () => { if (!mobile.matches) modal.close(true, false); });

        let drag;
        function reset() {
            drag = null;
            panel.classList.remove('is-dragging');
            panel.style.removeProperty('--drag');
        }
        heading.addEventListener('pointerdown', event => {
            if (!event.isPrimary || event.button !== 0 || event.target.closest('button') || !dialog.classList.contains('is-open')) return;
            drag = {id:event.pointerId, y:event.clientY, time:event.timeStamp, height:panel.offsetHeight};
            heading.setPointerCapture(event.pointerId);
        });
        heading.addEventListener('pointermove', event => {
            if (drag?.id !== event.pointerId) return;
            const distance = Math.max(0,event.clientY - drag.y);
            panel.classList.add('is-dragging');
            panel.style.setProperty('--drag',distance+'px');
        });
        heading.addEventListener('pointerup', event => {
            if (drag?.id !== event.pointerId) return;
            const distance = event.clientY - drag.y;
            const fast = distance > 42 && distance > (event.timeStamp - drag.time) * .65;
            if (distance > drag.height * .27 || fast) {
                panel.style.setProperty('--exit',panel.offsetHeight + 40 + 'px');
                modal.close();
            }
            reset();
        });
        heading.addEventListener('lostpointercapture', reset);
        heading.addEventListener('pointercancel', reset);
        dialog.addEventListener('close', () => {
            reset();
            panel.style.removeProperty('--exit');
        });
    }
}
