const menu = document.querySelector('.catalog-menu');
if (menu) {
    const pointer = matchMedia('(hover: hover) and (pointer: fine) and (min-width: 40.01rem)');
    let timer;
    menu.addEventListener('pointerenter', () => {
        if (pointer.matches) timer = setTimeout(() => { menu.open = true; }, 180);
    });
    menu.addEventListener('pointerleave', () => {
        clearTimeout(timer);
        if (pointer.matches && !menu.contains(document.activeElement)) menu.open = false;
    });
    document.addEventListener('click', event => {
        if (!menu.contains(event.target)) menu.open = false;
    });
    menu.addEventListener('keydown', event => {
        if (event.key === 'Escape' && menu.open) {
            menu.open = false;
            menu.querySelector('summary').focus();
        }
    });
}
if (menu) {
    const branches = [...menu.querySelectorAll('.catalog-branch')];
    for (const branch of branches) {
        branch.addEventListener('toggle', () => {
            if (branch.open) branches.filter(other => other !== branch).forEach(other => { other.open = false; });
        });
        let hoverTimer;
        const row = branch.parentElement;
        row.addEventListener('pointerenter', event => {
            if (event.pointerType === 'mouse' && innerWidth > 640) hoverTimer = setTimeout(() => { branch.open = true; }, 180);
        });
        row.addEventListener('pointerleave', () => clearTimeout(hoverTimer));
    }
}
