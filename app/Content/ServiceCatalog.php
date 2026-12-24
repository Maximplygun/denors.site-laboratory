<?php
declare(strict_types=1);
namespace Denors\Content;

final class ServiceCatalog
{
    public const ROOT = '/uslugi/';

    public static function pages(?ContentStore $store = null): array
    {
        $published = $store?->serviceSnapshots() ?? [];
        $pages = [];
        foreach (require dirname(__DIR__,2).'/config/service-pages.php' as $slug => $row) {
            [$label, $name, $lead, $icon] = $row;
            $path = self::ROOT.($slug === '' ? '' : $slug.'/');
            $pages[$path] = ($published[ContentRegistry::key('page',$path)] ?? []) + [
                'slug'=>$slug, 'label'=>$label, 'icon'=>$icon, 'path'=>$path,
                'title'=>$name, 'h1'=>$slug === '' ? $name.' систем безопасности' : $name,
                'lead'=>$lead, 'body_text'=>'', 'image'=>'', 'show_menu'=>true,
                'position'=>count($pages)*10,
            ];
        }
        uasort($pages, static fn($a,$b)=>$a['position'] <=> $b['position']);
        return $pages;
    }
}
