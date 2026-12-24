const nav = document.querySelector('.service-nav');
if (nav) {
    const menu = nav.querySelector('details');
    const toggle = menu.querySelector('summary');
    const desktop = matchMedia('(min-width:1024px)');
    let timer;
    function close() {
        clearTimeout(timer);
        menu.open = false;
    }
    function sync() {
        toggle.setAttribute('aria-expanded', String(menu.open));
        if (menu.open && desktop.matches) document.dispatchEvent(new Event('servicesopen'));
    }
    sync();
    menu.addEventListener('toggle', sync);
    nav.addEventListener('pointerenter', event => {
        clearTimeout(timer);
        if (desktop.matches && event.pointerType === 'mouse') menu.open = true;
    });
    nav.addEventListener('pointerleave', () => {
        if (desktop.matches && !nav.matches(':has(:focus-visible)')) timer = setTimeout(close, 190);
    });
    function outside(event) {
        if (desktop.matches && !nav.contains(event.target)) close();
    }
    document.addEventListener('pointerdown', outside);
    document.addEventListener('focusin', outside);
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && desktop.matches && menu.open) {
            close();
            toggle.focus();
        }
    });
    document.addEventListener('catalogopen', () => { if (desktop.matches) close(); });
    document.querySelector('#mobile-menu')?.addEventListener('close', close);
    document.querySelector('.drawer-tabs button')?.addEventListener('click', close);
    desktop.addEventListener('change', close);
}
