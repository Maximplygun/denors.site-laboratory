import {createModal} from './modal-dialog.js';

const dialog = document.querySelector('#consultation');
if (dialog && typeof dialog.showModal === 'function') {
    const panel = dialog.querySelector('.consultation__panel');
    const form = dialog.querySelector('form');
    const result = dialog.querySelector('[role=status]');
    const intro = dialog.querySelector('#consultation-intro');
    const context = dialog.querySelector('.consultation__context');
    const submit = form.querySelector('[type=submit]');
    const modal = createModal(dialog, dialog.querySelector('[data-modal-close]'), 250, panel);
    const fields = form.elements;
    let busy = false;
    let current = null;

    function viewport() {
        if (!dialog.open || !window.visualViewport) return;
        dialog.style.setProperty('--consult-height', visualViewport.height + 'px');
        dialog.style.setProperty('--consult-top', visualViewport.offsetTop + 'px');
        if (form.contains(document.activeElement)) document.activeElement.scrollIntoView({block:'nearest'});
    }
    function clearErrors() {
        result.textContent = '';
        result.classList.remove('is-error');
        form.querySelectorAll('[aria-invalid]').forEach(field => field.removeAttribute('aria-invalid'));
        form.querySelectorAll('.field__error').forEach(node => node.textContent = '');
    }
    function start(trigger) {
        const {consultation:type, inquiryProduct:id='', inquiryName:name='', service=''} = trigger.dataset;
        const origin = trigger.closest('#contact-sheet') ? document.querySelector('[data-contact-open]') : trigger;
        if (!busy && (current !== trigger || form.hidden)) {
            form.reset();
            clearErrors();
            form.hidden = intro.hidden = false;
            fields.namedItem('type').value = type;
            fields.product_id.value = id;
            fields.service.value = service;
            fields.attempt.value = Array.from(crypto.getRandomValues(new Uint8Array(16)), x => x.toString(16).padStart(2,'0')).join('');
            const category=trigger.dataset.categoryName;
            if (category) fields.comment.value='Категория: '+category+'\n';
            context.textContent = category ? 'Категория: '+category : name ? 'Вопрос по товару: ' + name :
                service ? trigger.dataset.serviceName || trigger.closest('article')?.querySelector('h3')?.textContent || '' :
                type === 'callback' ? 'Обратный звонок' : '';
            context.hidden = !context.textContent;
            current = trigger;
        }
        modal.open(origin);
        panel.scrollTop = 0;
        viewport();
    }
    document.querySelectorAll('[data-consultation]').forEach(link => {
        link.setAttribute('aria-haspopup','dialog');
        link.setAttribute('aria-controls',dialog.id);
        link.addEventListener('click', event => {
            if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            start(link);
        });
    });
    window.visualViewport?.addEventListener('resize',viewport);
    form.addEventListener('submit',async event => {
        event.preventDefault();
        if (busy || form.hidden) return;
        clearErrors();
        busy = submit.disabled = true;
        form.setAttribute('aria-busy','true');
        try {
            const response = await fetch(form.action,{method:'POST',body:new FormData(form),redirect:'error',signal:AbortSignal.timeout(20000)});
            const data = await response.json();
            result.textContent = data.message;
            if (response.ok && data.saved === true) {
                intro.hidden = context.hidden = form.hidden = true;
                form.reset();
                result.focus();
                return;
            }
            result.classList.add('is-error');
            for (const [key,message] of Object.entries(data.errors || {})) {
                const error = document.getElementById('consult-'+key+'-error');
                if (!error) continue;
                error.textContent = message;
                fields.namedItem(key).setAttribute('aria-invalid','true');
            }
            (form.querySelector('[aria-invalid]') || result).focus();
        } catch {
            result.classList.add('is-error');
            result.textContent = 'Не удалось подтвердить отправку. Проверьте соединение и повторите попытку.';
            result.focus();
        } finally {
            busy = submit.disabled = false;
            form.removeAttribute('aria-busy');
        }
    });
}
