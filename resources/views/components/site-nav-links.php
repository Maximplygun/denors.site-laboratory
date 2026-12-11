<a class="site-header__link" href="/">Главная</a>
<?php if ($data['catalogEnabled'] ?? false): ?><a class="site-header__link" href="/shop/">Каталог оборудования</a><?php endif; ?>
<?php if ($data['commerceEnabled'] ?? false): ?><a class="site-header__link" href="/cart/">Корзина</a><?php endif; ?>
<?php if ($data['estimatesEnabled'] ?? false): ?><a class="site-header__link" href="/estimate/">Смета</a><?php endif; ?>
<a class="site-header__link" href="#site-contacts">Контакты</a>
