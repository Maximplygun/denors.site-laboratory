const menu = document.querySelector('.catalog-menu');
const desktop = matchMedia('(min-width:1024px)');
if (menu) {
    const trigger = menu.querySelector('summary');
    const rows = [...menu.querySelectorAll('.catalog-menu__group')];
    let intent, leave, change;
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
        else menu.querySelectorAll('.catalog-branch[open]').forEach(branch => branch.open = false);
    });
    for (const row of rows) {
        const branch = row.querySelector('details');
        if (!branch) continue;
        row.addEventListener('pointerenter', event => {
            if (desktop.matches && event.pointerType === 'mouse') {
                clearTimeout(change);
                change = setTimeout(() => { branch.open = true; }, 160);
            }
        });
        row.addEventListener('pointerleave', () => clearTimeout(change));
        branch.querySelector('summary').addEventListener('click', () => clearTimeout(change));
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
        menu.querySelectorAll('.catalog-branch').forEach(item => item.open = false);
    });
}
