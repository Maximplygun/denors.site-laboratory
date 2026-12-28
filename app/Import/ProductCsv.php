<?php
declare(strict_types=1);
namespace Denors\Import;
use DOMDocument;
use DOMXPath;
use RuntimeException;
use Denors\Catalog\OriginalPath;

final class ProductCsv
{
    /** Decimal rubles to integer kopecks, without floating point rounding. */
    public static function priceKopecks(string $value): ?int
    {
        $value = trim($value);
        if ($value === '') return null;
        if (!preg_match('/\A(0|[1-9][0-9]{0,9})(?:[.,]([0-9]{1,2}))?\z/', $value, $matches)) {
            throw new RuntimeException('Invalid product price.');
        }
        $kopecks = (int)$matches[1] * 100 + (int)str_pad($matches[2] ?? '', 2, '0');
        return $kopecks === 0 ? null : $kopecks;
    }

    public static function seoText(string $value, string $title): string
    {
        $value = str_replace(['%%title%%', '%%sitename%%'], [$title, 'Денорс'], $value);
        if (str_contains($value, '%%')) throw new RuntimeException('Unsupported Yoast template variable.');
        return trim(preg_replace('/\s+/u', ' ', self::plainText($value)));
    }

    public static function plainText(string $html): string
    {
        $previous = libxml_use_internal_errors(true);
        try {
            $doc = new DOMDocument();
            $doc->loadHTML('<?xml encoding="UTF-8"><div>' . $html . '</div>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
            $xpath = new DOMXPath($doc);
            foreach ($xpath->query('//script|//style|//iframe|//noscript|//form|//svg') as $node) $node->parentNode?->removeChild($node);
            foreach ($xpath->query('//br|//p|//div|//li|//tr|//h1|//h2|//h3|//h4|//h5|//h6|//td|//th') as $node) {
                $node->parentNode?->insertBefore($doc->createTextNode("\n"), $node);
                if ($node->nextSibling) $node->parentNode?->insertBefore($doc->createTextNode("\n"), $node->nextSibling);
                else $node->parentNode?->appendChild($doc->createTextNode("\n"));
            }
            $text = str_replace("\xc2\xa0", ' ', $doc->textContent);
            $text = preg_replace('/[\t\x20]+/u', ' ', $text);
            $text = preg_replace('/ *\n */u', "\n", $text);
            return trim(preg_replace('/\n{3,}/u', "\n\n", $text));
        } finally { libxml_clear_errors(); libxml_use_internal_errors($previous); }
    }

    public static function imageUrl(string $url): bool
    {
        $p = parse_url($url);
        return $p !== false && ($p['scheme'] ?? '') === 'https' && ($p['host'] ?? '') === 'denors.ru'
            && !isset($p['port']) && !isset($p['user']) && !isset($p['pass'])
            && str_starts_with($p['path'] ?? '', '/wp-content/uploads/')
            && !preg_match('~[\x00-\x20\\\\]|\.\.~', rawurldecode($p['path'] ?? ''))
            && !preg_match('~\.(?:php[0-9]*|phtml|phar|cgi|pl|py|sh|shtml|htaccess)(?:\.|$)~i',rawurldecode($p['path'] ?? ''));
    }

    public static function suspectText(string $text):bool
    {
        return (bool)preg_match('/\x{FFFD}|Â°|Ã.|Ð.|Ñ.|\d\s*\?\s*\d|(?:мм|см|м|с)\?(?=[,.\s]|$)/u',$text);
    }

    public static function metadata(array $row):array
    {
        if (count($row)!==16) return [];
        $out=['brand'=>trim($row[13]??'')];
        foreach ([14=>'specifications',15=>'alts'] as $index=>$key) {
            $raw=trim($row[$index]??'');
            $values=$raw===''?[]:json_decode($raw,true,flags:JSON_THROW_ON_ERROR);
            if (!is_array($values) || ($key==='alts' && !array_is_list($values))) throw new RuntimeException('Invalid metadata.');
            foreach ($values as $label=>$value) {
                if (!is_string($value) || ($key==='specifications' && (!is_string($label)||trim($label)===''))) throw new RuntimeException('Invalid attribute.');
                if (trim($value)!=='') $out[$key][$label]=trim($value);
            }
        }
        return $out;
    }

    public function read(string $file): array
    {
        $stream = fopen($file, 'rb');
        if (!$stream) throw new RuntimeException('CSV cannot be read.');
        $groups = []; $blank = 0; $records = 0;
        try {
            $header = fgetcsv($stream, escape: '', separator: ';');
            $header[0] = ltrim($header[0], "\xef\xbb\xbf");
            $legacyHeader = ['ID','Sku','Наименование товара','Заголовок H1','Title','Description','URL','Изображения','Статус','Категории товаров'];
            $extendedHeader = $legacyHeader;
            $extendedHeader[5] = 'Content';
            array_push($extendedHeader, 'Цена', '_yoast_wpseo_title', '_yoast_wpseo_metadesc');
            $enhanced=$header===[...$extendedHeader,'Brand','Attributes JSON','Image ALT JSON'];
            $extended = $header === $extendedHeader || $enhanced;
            if (!$extended && $header !== $legacyHeader) throw new RuntimeException('Unexpected CSV header.');
            while (($row = fgetcsv($stream, escape: '', separator: ';')) !== false) {
                ++$records;
                if (count($row) !== count($header)) throw new RuntimeException('Unexpected CSV width at record ' . $records);
                if (!array_filter($row, static fn ($v) => trim((string)$v) !== '')) { ++$blank; continue; }
                foreach ($row as $value) if (!mb_check_encoding($value, 'UTF-8')) throw new RuntimeException('Invalid UTF-8.');
                if (ctype_digit($row[0]) && $row[2] !== '') $groups[] = ['row' => $row, 'record' => $records, 'continuations' => []];
                elseif ($groups !== []) $groups[array_key_last($groups)]['continuations'][] = $row;
                else throw new RuntimeException('Orphan CSV continuation.');
            }
        } finally { fclose($stream); }
        $products = []; $categories = []; $images = []; $repairs = []; $warnings = []; $paths = [];
        foreach ($groups as $group) {
            $r = $group['row']; $sourceRows = [$r, ...$group['continuations']];
            if ($enhanced) {
                if ($group['continuations']) throw new RuntimeException('Repair enhanced rows in the source first.');
                self::metadata($r);
            }
            if ($r[6] === '') {
                $trailer = null;
                foreach ($group['continuations'] as $fragment) {
                    if (str_starts_with($fragment[1], 'https://denors.ru/product/')) {
                        if ($trailer !== null || !in_array($fragment[3], ['instock','outofstock','onbackorder'], true)) throw new RuntimeException('Ambiguous repair.');
                        $trailer = $fragment;
                    }
                    $parts = $fragment;
                    while ($parts !== [] && end($parts) === '') array_pop($parts);
                    $text = $trailer === $fragment ? $fragment[0] : implode(';', $parts);
                    if ($trailer === $fragment && str_ends_with($text, '"')) $text = substr($text,0,-1);
                    $text = preg_replace('/\A(\s*)(?:span|strong|div)>/u', '$1', $text);
                    $r[5] .= str_replace('""', '"', $text);
                }
                if ($trailer === null) throw new RuntimeException('Missing repair trailer for ' . $r[0]);
                $emptyIndexes = $extended ? [4,9,10,11,12] : [4,6,7,8,9];
                foreach ($emptyIndexes as $index) if ($trailer[$index] !== '') throw new RuntimeException('Unexpected repair trailer.');
                $r[6] = $trailer[1]; $r[7] = $trailer[2]; $r[8] = $trailer[3]; $r[9] = $trailer[5];
                if ($extended) {
                    if (array_filter(array_slice($r, 10), static fn($value) => $value !== '')) throw new RuntimeException('Ambiguous repaired price/SEO fields.');
                    [$r[10], $r[11], $r[12]] = [$trailer[6], $trailer[7], $trailer[8]];
                }
                $repairs[] = ['source_id' => $r[0], 'record' => $group['record'], 'fragments' => count($group['continuations'])];
            } elseif ($group['continuations'] !== []) throw new RuntimeException('Unexpected continuation after complete product.');
            $url = parse_url($r[6]);
            if (($url['scheme'] ?? '') !== 'https' || ($url['host'] ?? '') !== 'denors.ru' || isset($url['query']) || isset($url['fragment'])) throw new RuntimeException('Invalid product URL: ' . $r[0]);
            $path = $url['path'] ?? ''; OriginalPath::validate($path);
            if (!str_starts_with($path, '/product/')) throw new RuntimeException('Unexpected product path.');
            if (isset($products[$r[0]]) || isset($paths[$path])) throw new RuntimeException('Duplicate product identity.');
            $paths[$path] = true;
            if (!in_array($r[8], ['instock','outofstock','onbackorder'], true)) throw new RuntimeException('Unknown stock status.');
            $links = [];
            foreach (preg_split('/,(?=[^,>]+>)/u', $r[9]) as $chain) {
                $parts = array_map('trim', explode('>', $chain)); $parent = null; $trail = [];
                foreach ($parts as $name) {
                    if ($name === '') throw new RuntimeException('Empty category segment.');
                    $trail[] = $name; $key = hash('sha256', json_encode($trail, JSON_UNESCAPED_UNICODE));
                    $categories[$key] = ['key' => $key, 'name' => $name, 'parent_key' => $parent, 'chain' => $trail];
                    $parent = $key;
                }
                $links[] = $parent;
            }
            $media = [];
            if (trim($r[7]) !== '') $media[] = ['url' => trim($r[7]), 'role' => 'gallery'];
            preg_match_all('~<img\b[^>]*\bsrc\s*=\s*["\x27]([^"\x27]+)~iu', $r[5], $matches);
            foreach ($matches[1] as $image) $media[] = ['url' => html_entity_decode($image, ENT_QUOTES | ENT_HTML5, 'UTF-8'), 'role' => 'description'];
            foreach ($media as $image) {
                if (!self::imageUrl($image['url'])) throw new RuntimeException('Unapproved image URL for product ' . $r[0]);
                $images[hash('sha256', $image['url'])] = $image['url'];
            }
            if (self::suspectText(self::plainText($r[5]))) $warnings[]=['source_id'=>$r[0],'field'=>'description_text','issue'=>'check_source_symbols'];
            if ($r[4] === '') $warnings[] = ['source_id' => $r[0], 'field' => 'seo_title', 'issue' => 'missing'];
            $products[$r[0]] = ['source_id' => (int)$r[0], 'sku' => $r[1], 'name' => $r[2], 'h1' => $r[3], 'seo_title' => $r[4],
                'description_text' => self::plainText($r[5]), 'source_description_html' => $r[5], 'original_url' => $r[6], 'original_path' => $path,
                'stock_status' => $r[8], 'categories' => array_values(array_unique($links)), 'images' => $media, 'source_rows' => $sourceRows];
            if ($extended) {
                $products[$r[0]]['price_kopecks'] = self::priceKopecks($r[10]);
                $products[$r[0]]['price_source'] = $r[10];
                $products[$r[0]]['seo_title'] = trim($r[11]) !== '' ? self::seoText($r[11], $r[2]) : $r[4];
                $products[$r[0]]['seo_description'] = trim($r[12]) !== '' ? self::seoText($r[12], $r[2]) : null;
            }
        }
        $sourceCount = count($products);
        $excluded = [];
        if ($extended) {
            // Owner approved publishing zero/missing-price products without a price.
            $needed = [];
            foreach ($products as $product) foreach ($product['images'] as $image) $needed[hash('sha256', $image['url'])] = true;
            $images = array_intersect_key($images, $needed);
        }
        return ['version' => $extended ? 2 : 1, 'zero_price_policy' => 'include_without_price', 'source_sha256' => hash_file('sha256', $file), 'products' => array_values($products), 'excluded_products' => $excluded, 'categories' => array_values($categories), 'images' => $images,
            'audit' => ['csv_records' => $records, 'blank_records' => $blank, 'source_products' => $sourceCount, 'products' => count($products), 'excluded_zero_price' => count(array_filter($excluded, static fn($p) => $p['reason'] === 'zero_price')), 'excluded_missing_price' => count(array_filter($excluded, static fn($p) => $p['reason'] === 'missing_price')), 'categories' => count($categories), 'unique_images' => count($images), 'repairs' => $repairs, 'warnings' => $warnings]];
    }
}
