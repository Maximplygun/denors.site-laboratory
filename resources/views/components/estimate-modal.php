<?php if ($data['estimatesEnabled']??false): ?>
<dialog class="estimate-modal" id="estimate-modal" aria-labelledby="estimate-modal-title" aria-describedby="estimate-modal-description">
    <header class="estimate-modal__header"><div><h2 id="estimate-modal-title">Ориентировочная смета</h2><p id="estimate-modal-description">Выберите оборудование и услуги — мы подготовим расчёт</p></div><button type="button" data-modal-close aria-label="Закрыть смету">×</button></header>
    <p class="estimate-modal__status" data-estimate-status role="status" tabindex="-1"></p>
    <div class="estimate-modal__body" data-estimate-host></div>
</dialog>
<script type="module" src="/assets/js/estimate-modal.js?v=estimate-responsive2"></script>
<?php endif; ?>
