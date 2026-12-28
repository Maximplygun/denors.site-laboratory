import {createModal} from './modal-dialog.js';

const gallery = document.querySelector('.product__gallery');
if (gallery) {
    const photos = [...gallery.querySelectorAll('img')];
    const thumbs = [...document.querySelectorAll('.product-thumbs button')];
    const zoom = document.querySelector('.product-zoom');
    const viewer = document.querySelector('.product-viewer');
    const preview = viewer.querySelector('img');
    const modal = createModal(viewer, zoom, 0);
    let index = 0;
    function select(next, scroll = true) {
        index = (next + photos.length) % photos.length;
        if (scroll) gallery.scrollLeft = gallery.clientWidth * index;
        thumbs.forEach((button, i) => button.setAttribute('aria-pressed', String(i === index)));
        if (viewer.open) {
            preview.src = photos[index].src;
            preview.alt = photos[index].alt;
        }
    }
    function show() {
        modal.open(zoom);
        select(index);
    }
    zoom.hidden = false;
    zoom.addEventListener('click', show);
    gallery.addEventListener('click', show);
    gallery.addEventListener('scroll', () => select(Math.round(gallery.scrollLeft / gallery.clientWidth), false));
    if (thumbs.length) {
        document.querySelector('.product-thumbs').hidden = false;
        thumbs.forEach((button, i) => button.addEventListener('click', () => select(i)));
        select(0);
    }
    viewer.querySelectorAll('[data-direction]').forEach(button => {
        button.addEventListener('click', () => select(index + Number(button.dataset.direction)));
    });
    viewer.addEventListener('keydown', event => {
        if (event.key === 'ArrowLeft') select(index - 1);
        if (event.key === 'ArrowRight') select(index + 1);
    });
}

const form = document.querySelector('.product-order');
if (form) {
    const input = form.elements.quantity;
    form.querySelectorAll('[data-quantity]').forEach(button => {
        button.hidden = false;
        button.addEventListener('click', () => {
            if (button.dataset.quantity === '1') input.stepUp();
            else input.stepDown();
        });
    });
    form.addEventListener('submit', async event => {
        const buy = event.submitter || form.querySelector('button[type=submit]');
        if (buy.getAttribute('formaction') !== '/cart/') return;
        event.preventDefault();
        if (buy.disabled) return;
        const feedback = document.querySelector('.product-feedback');
        const payload = new FormData(form);
        payload.set('presentation', 'product');
        buy.disabled = true;
        try {
            const response = await fetch('/cart/', {method:'POST', body:payload, redirect:'error'});
            if (!response.ok) {
                feedback.textContent = response.status === 403 ? 'Обновите страницу и повторите покупку.' : 'Проверьте количество и наличие товара.';
                return;
            }
            const {count} = await response.json();
            const cart = document.querySelector('.shell-cart');
            cart.querySelector('b').textContent = count;
            cart.setAttribute('aria-label', 'Корзина, товаров ' + count);
            feedback.textContent = 'Добавлено в корзину: ' + payload.get('quantity') + ' шт. ';
            const link = document.createElement('a');
            link.href = '/cart/';
            link.textContent = 'Перейти в корзину';
            feedback.append(link);
        } catch {
            feedback.textContent = 'Проверьте корзину перед повторным добавлением.';
        } finally {
            buy.disabled = false;
        }
    });
}

const helpPanel = document.querySelector('.product-help');
if (helpPanel && 'ResizeObserver' in window) {
    const fit = () => helpPanel.classList.toggle('can-stick', helpPanel.offsetHeight + 124 <= innerHeight);
    new ResizeObserver(fit).observe(helpPanel);
    addEventListener('resize', fit, {passive:true});
}
