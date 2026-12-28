<?php $inquiry = $data['consultation']->form($_SERVER['REQUEST_URI'] ?? '/'); ?>
<dialog id="consultation" class="consultation" aria-labelledby="consultation-title" aria-describedby="consultation-intro">
    <section class="consultation__panel">
        <header>
            <h2 id="consultation-title">Связаться с менеджером</h2>
            <button type="button" class="consultation__close" data-modal-close aria-label="Закрыть обращение" autofocus>
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 5l14 14M5 19 19 5"/></svg>
            </button>
        </header>
        <p id="consultation-intro" class="muted">Оставьте контакты и ваш вопрос — мы свяжемся с вами</p>
        <p class="consultation__context" hidden></p>
        <form action="/consultation/" method="post" novalidate>
            <?php foreach ($inquiry as $key=>$token): ?>
            <input type="hidden" name="<?= $key ?>" value="<?= $escape($token) ?>">
            <?php endforeach; ?>
            <input type="hidden" name="type">
            <input type="hidden" name="product_id">
            <input type="hidden" name="service">
            <input type="hidden" name="attempt">
            <label hidden>Сайт<input name="website" autocomplete="off" tabindex="-1"></label>
            <?php foreach ([
                'name'=>['Ваше имя','text','name',120],
                'phone'=>['Телефон','tel','tel',40],
                'email'=>['Электронная почта','email','email',254],
                'comment'=>['Ваш вопрос','textarea','off',2000],
            ] as $key=>[$label,$type,$autocomplete,$max]): ?>
            <div class="field">
                <label for="consult-<?= $key ?>"><?= $label ?><?= $key==='phone'||$key==='name'?' *':'' ?></label>
                <?php if ($type==='textarea'): ?>
                <textarea class="field__control" id="consult-comment" name="comment" rows="3" maxlength="2000" aria-describedby="consult-comment-error" placeholder="Опишите, какое оборудование или услуга вас интересует"></textarea>
                <?php else: ?>
                <input class="field__control" type="<?= $type ?>" name="<?= $key ?>" id="consult-<?= $key ?>" maxlength="<?= $max ?>" autocomplete="<?= $autocomplete ?>" aria-describedby="consult-<?= $key ?>-error" <?= $key!=='email'?'required':'' ?>>
                <?php endif; ?>
                <small class="field__error" id="consult-<?= $key ?>-error"></small>
            </div>
            <?php endforeach; ?>
            <div>
                <label class="check"><input name="consent" type="checkbox" required value="1" aria-describedby="consult-consent-error">
                    <span>Согласен на обработку персональных данных в соответствии с <a href="https://denors.ru/privacy-policy/" target="_blank" rel="noopener noreferrer">политикой конфиденциальности</a></span>
                </label>
                <small class="field__error" id="consult-consent-error"></small>
            </div>
            <button class="button" type="submit">Отправить обращение</button>
        </form>
        <p class="consultation__result" role="status" tabindex="-1"></p>
    </section>
</dialog>
<script type="module" src="/assets/js/consultation.js?v=categories1"></script>
