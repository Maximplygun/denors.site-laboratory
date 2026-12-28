const list = document.querySelector('.product-list');
list.addEventListener('input', ({target}) => {
    if (target.name !== 'price') return;
    const raw = target.value.trim();
    target.form.querySelector('button').disabled = !raw || raw === target.defaultValue;
    target.form.querySelector('small').textContent = !raw ? 'Для снятия цены введите 0' :
        raw === target.defaultValue ? 'Без изменений' : 'Не сохранено';
});
list.addEventListener('submit',async event => {
    const form = event.target;
    if (form.matches('.row-actions')) {
        if (event.submitter?.value === 'archive') {
            if (!confirm('Убрать товар с сайта? Его можно восстановить из архива.')) return event.preventDefault();
            const field = document.createElement('input');
            Object.assign(field,{type:'hidden',name:'confirmed',value:'1'});
            form.append(field);
        }
        return;
    }
    event.preventDefault();
    const input = form.elements.price;
    const button = form.querySelector('button');
    if (button.disabled) return;
    const status = form.querySelector('small');
    const data = new FormData(form);
    button.disabled = input.readOnly = true;
    status.textContent = 'Сохранение…';
    try {
        const response = await fetch(form.action,{method:'POST',body:data,redirect:'error'});
        if (!response.headers.get('content-type')?.includes('application/json')) throw new Error('Проверьте сессию');
        const result = await response.json();
        if (!response.ok || !Number.isInteger(result.version)) throw new Error(result.error || 'Не удалось сохранить');
        input.value = input.defaultValue = result.price===null?'':(result.price/100).toLocaleString('ru-RU',{minimumFractionDigits:2,maximumFractionDigits:2});
        form.closest('tr').querySelectorAll('[name=version]').forEach(field=>field.value=result.version);
        status.textContent = 'Сохранено · вручную';
    } catch (error) {
        status.textContent = error instanceof TypeError ? 'Проверьте соединение и сессию' : error.message;
        button.disabled = false;
    } finally { input.readOnly=false; }
});
