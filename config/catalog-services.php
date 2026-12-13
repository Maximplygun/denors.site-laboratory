<?php
declare(strict_types=1);
// Only the two services confirmed by the company slogan. No guessed specialty bindings.
// Future approved overrides: category_key => ['installation'=>['title'=>'...'], ...].
return [
    'defaults'=>[
        'installation'=>['title'=>'Нужен монтаж оборудования?'],
        'maintenance'=>['title'=>'Техническое обслуживание систем безопасности'],
    ],
    'categories'=>[],
];
