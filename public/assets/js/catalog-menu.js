const menu = document.querySelector('.catalog-menu');
const desktop = matchMedia('(min-width:1024px)');
if (menu) {
    const trigger = menu.querySelector('summary');
    const rows = [...menu.querySelectorAll('.catalog-menu__group')];
    const preview = document.createElement('div');
    preview.className = 'catalog-preview';
    preview.hidden = true;
    menu.querySelector('.catalog-menu__body').append(preview);
    let intent, leave, change;
    function select(row) {
        const branch = row.querySelector('details');
        rows.forEach(item => {
            const other = item.querySelector('details');
            if (other) other.open = other === branch;
        });
        preview.hidden = !!branch;
        if (branch) {
            const src = row.querySelector('a').dataset.picture;
            const children = branch.querySelector('.catalog-children');
            if (src && children.childElementCount < 5 && !children.querySelector('.branch-image')) {
                const picture = new Image();
                picture.alt = '';
                picture.className = 'branch-image';
                picture.src = src;
                children.append(picture);
            }
            return;
        }
        const link = row.querySelector('a').cloneNode(true);
        link.className = 'branch-title';
        link.textContent += ' →';
        preview.replaceChildren(link);
        if (link.dataset.picture) {
            const image = new Image();
            image.alt = '';
            image.src = link.dataset.picture;
            link.prepend(image);
        }
    }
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
        if (!desktop.matches || !menu.open) return;
        document.querySelector('.shell-more').open = false;
        document.dispatchEvent(new Event('catalogopen'));
        const first = rows.find(row => row.querySelector('details'));
        if (first) select(first);
    });
    for (const row of rows) {
        row.addEventListener('pointerenter', event => {
            if (desktop.matches && event.pointerType === 'mouse') {
                clearTimeout(change);
                change = setTimeout(() => select(row), 140);
            }
        });
        row.addEventListener('pointerleave', () => clearTimeout(change));
        const arrow = row.querySelector('summary');
        arrow?.addEventListener('click', event => {
            if (desktop.matches) { event.preventDefault(); select(row); }
        });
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
        preview.hidden = true;
    });
}
