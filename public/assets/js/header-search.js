const form = document.querySelector('.shell-search');
if (form) {
    const input = form.elements.q;
    const button = form.querySelector('.shell-search-open');
    const dismiss = form.querySelector('.shell-search-close');
    button.type = 'button';
    const panel = form.querySelector('.shell-results');
    const list = panel.querySelector('[role=listbox]');
    const status = panel.querySelector('[role=status]');
    const all = panel.querySelector('.shell-all');
    const stock = {instock:'В наличии', outofstock:'Нет в наличии', onbackorder:'Под заказ'};
    let timer, pending, selected = -1;
    input.setAttribute('role','combobox');
    input.setAttribute('aria-autocomplete','list');
    input.setAttribute('aria-controls',list.id);
    input.setAttribute('aria-expanded','false');
    function reset() {
        clearTimeout(timer);
        pending?.abort();
        selected = -1;
        panel.hidden = true;
        list.replaceChildren();
        input.removeAttribute('aria-activedescendant');
        input.setAttribute('aria-expanded','false');
    }
    document.addEventListener('servicesopen', close);
    function close() {
        reset();
        form.classList.remove('is-searching');
        button.setAttribute('aria-expanded','false');
    }
    function render(item, index) {
        const link = document.createElement('a');
        link.id = 'suggestion-' + index;
        link.href = item.url;
        link.tabIndex = -1;
        link.setAttribute('role','option');
        link.setAttribute('aria-selected','false');
        if (item.image) {
            const image = new Image(48,48);
            image.alt = '';
            image.src = item.image;
            link.append(image);
        }
        const label = document.createElement('span');
        label.textContent = item.name;
        const meta = document.createElement('small');
        meta.textContent = [item.sku && 'Арт. ' + item.sku, stock[item.stock]].filter(Boolean).join(' · ');
        label.append(meta);
        link.append(label);
        if (item.price) {
            const price = document.createElement('strong');
            price.textContent = item.price;
            link.append(price);
        }
        list.append(link);
    }
    async function suggest(query) {
        pending = new AbortController();
        const {signal} = pending;
        const params = new URLSearchParams({q:query});
        all.href = form.action + '?' + params;
        try {
            const response = await fetch('/shop/suggest/?' + params, {signal});
            if (!response.ok) throw new Error();
            const items = await response.json();
            if (signal.aborted) return;
            items.forEach(render);
            status.textContent = items.length ? '' : 'По вашему запросу ничего не найдено';
        } catch {
            if (signal.aborted) return;
            status.textContent = 'Подсказки недоступны. Нажмите Enter для поиска в каталоге.';
        }
        panel.hidden = false;
        input.setAttribute('aria-expanded',String(list.childElementCount > 0));
    }
    function schedule() {
        reset();
        const query = input.value.trim();
        if (query.length >= 2) timer = setTimeout(() => suggest(query), 300);
    }
    input.addEventListener('input',schedule);
    button.addEventListener('click', () => {
        if (form.classList.contains('is-searching')) return close();
        form.classList.add('is-searching');
        button.setAttribute('aria-expanded','true');
        input.focus();
        schedule();
    });
    dismiss.addEventListener('click', () => { close(); button.focus(); });
    form.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            event.preventDefault();
            close();
            button.focus();
        }
        if (event.target !== input || !list.childElementCount) return;
        if (event.key === 'Enter' && selected >= 0) {
            event.preventDefault();
            list.children[selected].click();
        }
        if (!['ArrowDown','ArrowUp'].includes(event.key)) return;
        event.preventDefault();
        const size = list.childElementCount;
        const down = event.key === 'ArrowDown';
        selected = selected < 0 ? (down ? 0 : size-1) : (selected + (down ? 1 : -1) + size) % size;
        [...list.children].forEach((option,i) => option.setAttribute('aria-selected',String(i===selected)));
        const active = list.children[selected];
        input.setAttribute('aria-activedescendant',active.id);
        active.scrollIntoView({block:'nearest'});
    });
    function outside(event) {
        if (!form.contains(event.target)) close();
    }
    document.addEventListener('pointerdown',outside);
    document.addEventListener('focusin',outside);
    document.addEventListener('catalogopen',close);
    window.addEventListener('pagehide',close);
}
const badge = document.querySelector('.shell-cart b');
if (badge) {
    const cart = badge.parentElement;
    new MutationObserver(() => cart.classList.add('is-updated')).observe(badge,{childList:true});
    badge.addEventListener('animationend',() => cart.classList.remove('is-updated'));
}
