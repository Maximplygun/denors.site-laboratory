<?php
declare(strict_types=1);

namespace Denors\Controllers;

use Denors\Content\BlogCatalog;
use Denors\Http\Response;
use Denors\Support\{SiteUrl, View};

final readonly class BlogController
{
    public function __construct(private View $view, private SiteUrl $siteUrl, private BlogCatalog $catalog) {}

    public function listing(?string $categorySlug = null, string $uri = ''): Response
    {
        $category = $categorySlug === null ? null : $this->catalog->categories[$categorySlug];
        $posts = array_values(array_filter($this->catalog->posts, static fn(array $post): bool => $categorySlug === null || $post['category_slug'] === $categorySlug));
        parse_str(explode('?', $uri, 2)[1]??'', $query);
        $page = $query['page']??'1';
        if (!is_string($page) || !preg_match('/\A[1-9][0-9]{0,5}\z/', $page)) return new Response('', 404);
        $page = (int)$page;
        $totalPages = max(1, (int)ceil(count($posts)/12));
        if ($page>$totalPages) return new Response('', 404);
        $basePath = $category['path']??'/blog/';
        return new Response($this->view->render('pages/blog', [
            'mode'=>'listing', 'heading'=>$category['name']??'Блог', 'title'=>($category['name']??'Блог').' — Денорс',
            'canonical'=>$this->siteUrl->absolute($basePath).($page>1?'?page='.$page:''), 'category'=>$category,
            'categories'=>$this->catalog->categories, 'posts'=>array_slice($posts,($page-1)*12,12),
            'currentPage'=>$page, 'totalPages'=>$totalPages, 'basePath'=>$basePath,
            'homeUrl'=>$this->siteUrl->origin, 'blogUrl'=>$this->siteUrl->absolute('/blog/'),
            'categoryUrl'=>$category===null?null:$this->siteUrl->absolute($category['path']),
        ]));
    }

    public function article(string $path): Response
    {
        $post = $this->catalog->posts[$path];
        return new Response($this->view->render('pages/blog', [
            'mode'=>'article', 'heading'=>$post['h1'], 'title'=>$post['title'],
            'canonical'=>$this->siteUrl->absolute($path), 'category'=>$this->catalog->categories[$post['category_slug']],
            'post'=>$post, 'imageUrl'=>$this->siteUrl->absolute($post['image']),
            'homeUrl'=>$this->siteUrl->origin, 'blogUrl'=>$this->siteUrl->absolute('/blog/'),
            'categoryUrl'=>$this->siteUrl->absolute($this->catalog->categories[$post['category_slug']]['path']),
        ]));
    }
}
