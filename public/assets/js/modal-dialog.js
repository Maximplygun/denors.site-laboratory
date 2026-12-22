// Shared by the existing menu and the contact sheet. One active modal/scroll lock.
let active = null;
export function createModal(dialog, opener, duration = 220, slidingPanel = null) {
    const reduced = matchMedia('(prefers-reduced-motion: reduce)');
    const properties = ['position', 'top', 'left', 'width', 'paddingRight'];
    let saved, scroll, timer, frame, closing = false, restore = true;
    const onSlideEnd = event => {
        if (closing && event.target === slidingPanel && event.propertyName === 'transform') finish();
    };
    const finish = () => {
        slidingPanel?.removeEventListener('transitionend', onSlideEnd);
        clearTimeout(timer); cancelAnimationFrame(frame);
        dialog.classList.remove('is-open');
        if (dialog.open) dialog.close();
        if (saved) {
            for (const key of properties) document.body.style[key] = saved[key];
            saved = null;
            window.scrollTo(0, scroll);
        }
        closing = false;
        opener.setAttribute('aria-expanded', 'false');
        if (active === api) active = null;
    };
    const close = (immediate = false, restoreFocus = true) => {
        if (!dialog.open || closing && !immediate) return;
        restore = restoreFocus; closing = true;
        cancelAnimationFrame(frame); dialog.classList.remove('is-open');
        if (immediate || reduced.matches) finish();
        else if (slidingPanel) {
            slidingPanel.addEventListener('transitionend', onSlideEnd);
            // Fallback when interrupted before the first painted frame.
            timer = setTimeout(finish, duration + 65);
        } else timer = setTimeout(finish, duration);
    };
    const api = {
        close,
        open(trigger = opener) {
            if (dialog.open) {
                if (slidingPanel && closing) {
                    clearTimeout(timer);
                    slidingPanel.removeEventListener('transitionend', onSlideEnd);
                    closing = false;
                    dialog.classList.add('is-open');
                }
                return;
            }
            active?.close(true, false);
            opener = trigger;
            restore = true; scroll = window.scrollY;
            saved = Object.fromEntries(properties.map(key => [key, document.body.style[key]]));
            const scrollbar = innerWidth - document.documentElement.clientWidth;
            const padding = parseFloat(getComputedStyle(document.body).paddingRight) || 0;
            Object.assign(document.body.style, { position: 'fixed', top: `-${scroll}px`, left: '0', width: '100%', paddingRight: `${padding + scrollbar}px` });
            dialog.showModal(); active = api; opener.setAttribute('aria-expanded', 'true');
            dialog.getBoundingClientRect();
            const reveal = () => dialog.classList.add('is-open');
            if (slidingPanel && !reduced.matches) {
                frame = requestAnimationFrame(() => { frame = requestAnimationFrame(reveal); });
            } else frame = requestAnimationFrame(reveal);
        }
    };
    dialog.querySelector('[data-modal-close]')?.addEventListener('click', () => close());
    dialog.addEventListener('cancel', event => { event.preventDefault(); close(); });
    dialog.addEventListener('click', event => {
        if (event.target === dialog) close();
        if (event.target instanceof Element && event.target.closest('a[href]:not([href^="#"])')) close(true, false);
    });
    dialog.addEventListener('keydown', event => {
        if (event.key === 'Escape') { event.preventDefault(); close(); return; }
        if (event.key !== 'Tab') return;
        const controls = [...dialog.querySelectorAll('button:not(:disabled), summary, a[href], input:not(:disabled), textarea:not(:disabled), select:not(:disabled)')].filter(el => el.getClientRects().length);
        const first = controls[0], last = controls.at(-1);
        if (first && event.shiftKey && document.activeElement === first) {event.preventDefault(); last.focus();}
        else if (last && !event.shiftKey && document.activeElement === last) {event.preventDefault(); first.focus();}
    });
    dialog.addEventListener('close', () => {
        if (dialog.open) return;
        if (saved) finish();
        if (restore && !opener.hidden) opener.focus({preventScroll: true});
    });
    window.addEventListener('pagehide', () => close(true, false));
    return api;
}
