<?php
declare(strict_types=1);

namespace Denors\Catalog;

use InvalidArgumentException;

/** Presentation data only; not a database model or an import format. */
final readonly class CategoryLink
{
    public static function href(array $category, string $fallbackAction='/shop/'): string
    {
        if(!empty($category['original_path'])){OriginalPath::validate($category['original_path']);return $category['original_path'];}
        OriginalPath::validate($fallbackAction);
        if(!preg_match('/\A[a-f0-9]{64}\z/',$category['key']??''))throw new InvalidArgumentException('Invalid category key.');
        return $fallbackAction.'?category='.$category['key'];
    }
    public function __construct(public string $title, public string $originalPath)
    {
        OriginalPath::validate($originalPath);
        if (trim($title) === '') {
            throw new InvalidArgumentException('Invalid catalog category title.');
        }
    }
}
