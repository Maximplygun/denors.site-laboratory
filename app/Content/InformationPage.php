<?php
declare(strict_types=1);

namespace Denors\Content;

use Denors\Catalog\OriginalPath;
use InvalidArgumentException;

/** Presentation data only. Creating this object never publishes a route. */
final readonly class InformationPage
{
    /** @param list<array{heading:string,paragraphs?:list<string>,bullets?:list<string>}> $sections */
    public function __construct(
        public string $originalPath,
        public string $title,
        public string $h1,
        public array $sections,
        public ?string $description = null,
        public ?string $lead = null,
        public bool $contentPending = false,
        public bool $hasSupplementaryContent = false,
    ) {
        OriginalPath::validate($originalPath);
        self::text($title, 500);
        self::text($h1, 500);
        if ($description !== null) self::text($description, 2000);
        if ($lead !== null) self::text($lead, 5000);
        if (!array_is_list($sections) || (!$contentPending && !$hasSupplementaryContent && count($sections) < 1) || count($sections) > 30) {
            throw new InvalidArgumentException('One to thirty content sections required.');
        }
        foreach ($sections as $section) {
            if (!is_array($section) || array_diff(array_keys($section), ['heading', 'paragraphs', 'bullets'])) {
                throw new InvalidArgumentException('Invalid content section.');
            }
            self::text($section['heading'] ?? null, 500);
            $size = 0;
            foreach (['paragraphs', 'bullets'] as $key) {
                $items = $section[$key] ?? [];
                if (!is_array($items) || !array_is_list($items) || count($items) > 100) {
                    throw new InvalidArgumentException('Invalid content list.');
                }
                foreach ($items as $item) self::text($item, 20000);
                $size += count($items);
            }
            if ($size === 0) throw new InvalidArgumentException('Section content required.');
        }
    }

    private static function text(mixed $value, int $maxLength): void
    {
        if (!is_string($value) || trim($value) === '' || !mb_check_encoding($value, 'UTF-8')
            || mb_strlen($value) > $maxLength || preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/', $value)) {
            throw new InvalidArgumentException('Invalid information page text.');
        }
    }
}
