<?php
declare(strict_types=1);

use Denors\Content\InformationPage;

// Owner-approved original paths. Fill sections/SEO here, then set contentPending=false.
// Empty pages are explicitly pending, never treated as completed content by the release audit.
return [
    new InformationPage('/about_us/', 'О компании — Денорс', 'О компании', [], contentPending: true),
    new InformationPage('/reviews/', 'Отзывы — Денорс', 'Отзывы', [], contentPending: true),
    new InformationPage('/akczii-i-skidki/', 'Акции и скидки — Денорс', 'Акции и скидки', [], contentPending: true),
    new InformationPage('/blog/', 'Блог — Денорс', 'Блог', [], contentPending: true),
    new InformationPage('/contacts/', 'Контакты — Денорс', 'Контакты', [], contentPending: true),
];
