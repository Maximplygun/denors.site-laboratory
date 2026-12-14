<?php foreach ($data['informationPages'] ?? [] as $informationPage): ?>
                <?php if ($informationPage->originalPath === '/contacts/'): ?><a href="/blog/">Блог</a><?php endif; ?>
                <a href="<?= $escape($informationPage->originalPath) ?>"><?= $escape($informationPage->h1) ?></a>
                <?php endforeach; ?>
