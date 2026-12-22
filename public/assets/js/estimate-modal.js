import { createModal } from './modal-dialog.js';

const dialog = document.querySelector('#estimate-modal');
if (dialog && typeof dialog.showModal === 'function') {
    const host = dialog.querySelector('[data-estimate-host]');
    const status = dialog.querySelector('[data-estimate-status]');
    const modal = createModal(dialog, dialog.querySelector('[data-modal-close]'), 250);
    document.querySelectorAll('a[href="/estimate/"], a[data-catalog-estimate], button[formaction="/estimate/"]').forEach(trigger => {
        trigger.setAttribute('aria-haspopup', 'dialog');
        trigger.setAttribute('aria-controls', dialog.id);
    });
    let busy = false, uncertain = false, savedDraft = [];
    let catalogContext = new URLSearchParams(), freshContext = false;
    const money = value => new Intl.NumberFormat('ru-RU', { style: 'currency', currency: 'RUB' }).format(value / 100);
    const formFields = () => [...(host.querySelector('[data-estimate-submit]')?.elements || [])].filter(el => el.name && el.type !== 'hidden');
    const draft = () => formFields().map(el => ({name: el.name, value: el.value, checked: el.checked, type: el.type}));
    const restore = values => {
        for (const saved of values) {
            const fields = formFields().filter(el => el.name === saved.name);
            for (const el of fields) {
                if (['checkbox', 'radio'].includes(saved.type)) { if (el.value === saved.value) el.checked = saved.checked; }
                else {
                    if (el instanceof HTMLSelectElement && ![...el.options].some(option => option.value === saved.value)) el.add(new Option(saved.value, saved.value));
                    el.value = saved.value;
                }
            }
        }
    };
    const enhance = () => {
        host.querySelectorAll('[data-step]').forEach(button => { button.hidden = false; });
        host.querySelectorAll('[data-estimate-fallback]').forEach(button => { button.hidden = true; });
    };
    const focusResult = (id, failed, saved) => {
        const target = saved ? host.querySelector('[data-estimate-success]') : failed ? host.querySelector('#form-errors') : id ? document.getElementById(id) : null;
        if (dialog.open) (target || host.querySelector('input, a, button'))?.focus({ preventScroll: !failed });
    };
    async function request(data = null, focusId = null) {
        if (busy) return false;
        busy = true;
        host.setAttribute('aria-busy', 'true');
        status.textContent = data ? 'Сохраняем изменения…' : 'Загружаем смету…';
        const values = draft();
        if (values.length) savedDraft = values;
        const locked = [...host.querySelectorAll('[data-estimate-change] button:not(:disabled), [data-estimate-change] input[name="quantity"]:not(:disabled)')];
        locked.forEach(control => { control.disabled = true; });
        try {
            if (data) {data.set('presentation', 'modal');if(catalogContext.has('service')){data.set('catalog_service',catalogContext.get('service'));data.set('catalog_category',catalogContext.get('category')||'');}}
            const response = await fetch(data ? '/estimate/' : '/estimate/?view=modal'+(catalogContext.toString()?'&'+catalogContext.toString():''), {
                method: data ? 'POST' : 'GET', body: data ? new URLSearchParams(data) : null,
                credentials: 'same-origin', headers: { Accept: 'application/json' }, cache: 'no-store',
                signal: AbortSignal.timeout(20000)
            });
            if (![200, 403, 422].includes(response.status) || !response.headers.get('content-type')?.includes('application/json')) throw new Error('response');
            const result = await response.json();
            if (typeof result.html !== 'string' || typeof result.saved !== 'boolean') throw new Error('response');
            // Fragments originate only from the same-origin, escaped PHP template.
            const latest = draft();
            if (latest.length) savedDraft = latest;
            host.innerHTML = result.html;
            if (!result.saved) restore(savedDraft);
            else {savedDraft = [];catalogContext=new URLSearchParams();freshContext=false;}
            if(freshContext){const input=[...host.querySelectorAll('[name="services[]"]')].find(el=>el.value===catalogContext.get('service'));if(input){input.checked=true;freshContext=false;}}
            enhance(); uncertain = false;
            status.textContent = result.saved ? 'Сохранено в тестовом режиме. Письмо менеджеру не отправлялось.' : response.ok ? '' : 'Проверьте отмеченные поля. Данные не отправлены.';
            focusResult(focusId, !response.ok, result.saved);
            return response.ok;
        } catch {
            uncertain = true;
            status.textContent = 'Не удалось получить подтверждение сервера. Данные формы сохранены в окне. Откройте смету снова для сверки состава; повторная отправка использует тот же ключ.';
            if (dialog.open) status.focus();
            return false;
        } finally { locked.forEach(control => { control.disabled = false; }); busy = false; host.removeAttribute('aria-busy'); }
    }
    const viewport = () => {
        const view = window.visualViewport;
        if (view) {
            dialog.style.setProperty('--estimate-viewport-height', `${Math.floor(view.height)}px`);
            dialog.style.setProperty('--estimate-viewport-top', `${Math.floor(view.offsetTop)}px`);
            dialog.style.setProperty('--estimate-viewport-bottom', `${Math.max(0, Math.floor(innerHeight - view.height - view.offsetTop))}px`);
            if (dialog.open && host.contains(document.activeElement)) document.activeElement.scrollIntoView({ block: 'nearest' });
        }
    };
    window.visualViewport?.addEventListener('resize', viewport);
    window.visualViewport?.addEventListener('scroll', viewport);
    function openEstimateModal(trigger) { modal.open(trigger); viewport(); }
    async function addProductToEstimate(form, trigger) {
        if (busy) return;
        const data = new FormData(form);
        if (data.get('quantity_source') !== 'product') data.set('quantity', '1');
        trigger.disabled = true;
        openEstimateModal(trigger);
        try { await request(data); } finally {
            trigger.disabled = false;
            if (!dialog.open && document.activeElement === document.body) trigger.focus({ preventScroll: true });
        }
    }
    function updateEstimateQuantity(form, focusId) { return request(new FormData(form), focusId); }
    function recalculate() {
        let total = 0, known = false;
        for (const row of host.querySelectorAll('[data-estimate-item]')) {
            if (row.dataset.price === '') continue;
            const quantity = row.querySelector('[name="quantity"]');
            if (!quantity.checkValidity()) return;
            const sum = Number(row.dataset.price) * Number(quantity.value);
            row.querySelector('[data-line-total]').textContent = money(sum);
            total += sum; known = true;
        }
        const target = host.querySelector('[data-estimate-total]');
        if (target) target.textContent = `Оборудование: ${known ? money(total) : 'цена уточняется'}`;
    }
    document.addEventListener('click', event => {
        const link = event.target.closest('a[href="/estimate/"],a[data-catalog-estimate]');
        if (!link || event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || link.target || link.hasAttribute('download')) return;
        event.preventDefault();
        if(link.hasAttribute('data-catalog-estimate')){catalogContext=new URLSearchParams(new URL(link.href).search);freshContext=true;}
        // The drawer closes when this dialog opens. Return focus to its visible trigger.
        const origin = link.closest('#mobile-menu') ? document.querySelector('[aria-controls="mobile-menu"]') : link;
        openEstimateModal(origin ?? link); request();
    });
    document.addEventListener('submit', event => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) return;
        const button = event.submitter;
        const isAdd = form.querySelector('[name="action"]')?.value === 'add' && button?.getAttribute('formaction') === '/estimate/';
        const inside = host.contains(form);
        if (!inside && !isAdd) return;
        event.preventDefault();
        if (busy) return;
        if (uncertain && inside && form.hasAttribute('data-estimate-change')) { request(); return; }
        if (isAdd) { addProductToEstimate(form, button); return; }
        if (form.querySelector('[name="action"]')?.value === 'update') updateEstimateQuantity(form, document.activeElement?.id);
        else request(new FormData(form), document.activeElement?.id);
    });
    host.addEventListener('click', event => {
        const button = event.target.closest('[data-step]');
        if (!button || busy) return;
        const input = button.form.querySelector('[name="quantity"]');
        const next = Number(input.value) + Number(button.dataset.step);
        if (!Number.isInteger(next) || next < Number(input.min) || next > Number(input.max)) return;
        input.value = String(next); recalculate();
        button.form.requestSubmit();
    });
    host.addEventListener('change', event => {
        if (!event.target.matches('[data-estimate-change] [name="quantity"]') || busy) return;
        if (event.target.reportValidity()) { recalculate(); event.target.form.requestSubmit(); }
    });
    // Keep typed contact/object data even while an equipment request is in flight.
    host.addEventListener('input', event => {
        if (event.target.matches('[data-estimate-change] [name="quantity"]') && !busy) recalculate();
        if (busy) status.textContent = 'Сохраняем состав сметы…';
    });
}
