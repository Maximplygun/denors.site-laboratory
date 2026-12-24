const menu = document.querySelector('.catalog-menu');
const desktop = matchMedia('(min-width:1024px)');
if (menu) {
    const trigger = menu.querySelector('summary');
    const rows = [...menu.querySelectorAll('.catalog-menu__group')];
    let intent, leave, change, activeCategory = null;
    const branches = [...menu.querySelectorAll('.catalog-branch')];
    function expand(branch, open) {
        branch.open = open;
        branch.querySelector('summary').setAttribute('aria-expanded', String(open));
        if (!open) {
            for (const child of branch.querySelectorAll('.catalog-branch[open]')) {
                child.open = false;
                child.querySelector('summary').setAttribute('aria-expanded', 'false');
            }
        }
    }
    function activate(branch) {
        if (activeCategory && activeCategory !== branch) expand(activeCategory, false);
        activeCategory = branch;
        if (branch) expand(branch, true);
    }
    function reset() {
        clearTimeout(change);
        activate(null);
    }
    for (const branch of branches) {
        const arrow = branch.querySelector('summary');
        arrow.setAttribute('aria-expanded', String(branch.open));
        branch.addEventListener('toggle', () => {
            arrow.setAttribute('aria-expanded', String(branch.open));
        });
        arrow.addEventListener('click', event => {
            event.preventDefault();
            clearTimeout(change);
            if (branch.parentElement.classList.contains('catalog-menu__group')) {
                activate(activeCategory === branch ? null : branch);
            } else {
                expand(branch, !branch.open);
            }
        });
    }
    menu.closest('header').querySelector('#mobile-menu').addEventListener('close', reset);
    document.addEventListener('servicesopen', close);
    function close() {
        clearTimeout(intent); clearTimeout(leave); clearTimeout(change);
        if (desktop.matches) menu.open = false;
    }
    function enter() {
        clearTimeout(leave);
        clearTimeout(intent);
    }
    trigger.addEventListener('pointerenter', event => {
        if (!desktop.matches || event.pointerType !== 'mouse') return;
        enter();
        intent = setTimeout(() => { menu.open = true; }, 135);
    });
    trigger.addEventListener('click', enter);
    menu.addEventListener('pointerenter', enter);
    menu.addEventListener('pointerleave', () => {
        clearTimeout(intent);
        if (!menu.matches(':focus-visible, :has(:focus-visible)')) leave = setTimeout(close, 210);
    });
    menu.addEventListener('toggle', () => {
        if (!desktop.matches) return;
        if (menu.open) document.dispatchEvent(new Event('catalogopen'));
        else reset();
    });
    for (const row of rows) {
        const branch = row.querySelector('details');
        // A layout change can place another row under a stationary mouse.
        // Only actual pointer movement may initiate a new hover.
        let inside = false;
        row.addEventListener('pointermove', event => {
            if (inside) return;
            inside = true;
            if (desktop.matches && event.pointerType === 'mouse') {
                clearTimeout(change);
                change = setTimeout(() => activate(branch), 140);
            }
        });
        row.addEventListener('pointerleave', () => { inside = false; clearTimeout(change); });
    }
    function outside(event) {
        if (desktop.matches && !menu.contains(event.target)) close();
    }
    document.addEventListener('click', outside);
    document.addEventListener('focusin', outside);
    document.addEventListener('keydown', event => {
        if (desktop.matches && menu.open && event.key === 'Escape') { close(); trigger.focus(); }
    });
    desktop.addEventListener('change', () => {
        close();
        reset();
    });
}
