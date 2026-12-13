<?php
declare(strict_types=1);

namespace Denors\Content;

use Denors\Catalog\OriginalPath;
use InvalidArgumentException;

final readonly class BlogCatalog
{
    public array $categories;
    public array $posts;

    public function __construct(string $file, ?ContentStore $content=null)
    {
        $data = json_decode(file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
        $categories = []; $posts = []; $paths = ['/blog/'];
        foreach ($data['categories'] as $category) {
            if($content!==null)$category=$content->blogCategory($category);
            self::slug($category['slug']);
            if ($category['path'] !== '/blog/'.$category['slug'].'/' || isset($categories[$category['slug']])) {
                throw new InvalidArgumentException('Duplicate/invalid blog category.');
            }
            OriginalPath::validate($category['original_path']);
            self::text($category['name']);
            $categories[$category['slug']] = $category;
            $paths[] = $category['path'];
        }
        foreach ($data['posts'] as $post) {
            if($content!==null)$post=$content->post($post);
            self::slug($post['slug']);
            if (!isset($categories[$post['category_slug']]) || $post['path'] !== '/blog/'.$post['category_slug'].'/'.$post['slug'].'/') {
                throw new InvalidArgumentException('Invalid post category/path.');
            }
            OriginalPath::validate($post['original_path']);
            if (in_array($post['path'], $paths, true)) throw new InvalidArgumentException('Duplicate post path.');
            foreach (['title','h1','description'] as $key) self::text($post[$key]);
            if (!preg_match('/\A\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}\+00:00\z/', $post['published_at'])) {
                throw new InvalidArgumentException('Invalid source date.');
            }
            if (!preg_match('~\A/assets/images/blog/[a-z0-9-]+\.png\z~', $post['image'])) throw new InvalidArgumentException('Invalid blog image.');
            if (!array_is_list($post['blocks']) || $post['blocks'] === []) throw new InvalidArgumentException('Article body required.');
            foreach ($post['blocks'] as $block) {
                if (in_array($block['type'], ['heading','paragraph'], true)) self::text($block['text']);
                elseif (in_array($block['type'], ['ul','ol'], true)) {
                    if (isset($block['start']) && (!is_int($block['start']) || $block['start']<1 || $block['start']>1000)) throw new InvalidArgumentException('Invalid list start.');
                    if (!array_is_list($block['items']) || $block['items'] === []) throw new InvalidArgumentException('List items required.');
                    foreach ($block['items'] as $item) self::text($item);
                } else throw new InvalidArgumentException('Unsupported article block.');
            }
            $posts[$post['path']] = $post;
            $paths[] = $post['path'];
        }
        $this->categories = $categories;
        $this->posts = $posts;
    }

    public function paths(): array
    {
        return array_merge(['/blog/'], array_column($this->categories, 'path'), array_keys($this->posts));
    }

    private static function slug(string $value): void
    {
        if (!preg_match('/\A[a-z0-9]+(?:[-_][a-z0-9]+)*\z/', $value)) throw new InvalidArgumentException('Invalid blog slug.');
    }

    private static function text(string $value): void
    {
        if (trim($value) === '' || !mb_check_encoding($value,'UTF-8')) throw new InvalidArgumentException('Blog text required.');
    }
}
