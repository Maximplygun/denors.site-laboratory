<?php
declare(strict_types=1);

namespace Denors\Support;

final class Money
{
    public static function format(?int $kopecks): ?string
    {
        if ($kopecks === null) return null;
        $whole = intdiv($kopecks, 100);
        $fraction = $kopecks % 100;
        return preg_replace('/\B(?=(\d{3})+(?!\d))/', ' ', (string) $whole)
            . ($fraction === 0 ? '' : ',' . str_pad((string) $fraction, 2, '0', STR_PAD_LEFT)) . ' ₽';
    }
}
