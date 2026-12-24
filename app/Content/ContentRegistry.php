<?php
declare(strict_types=1);
namespace Denors\Content;

final class ContentRegistry
{
    public const KINDS=['page','post','blog_category','service','project','review','hero','layout'];
    public const CUSTOM=['service','project','review'];
    public static function key(string $kind,string $identity):string{return hash('sha256',$kind.':'.$identity);}
    public static function definitions():array
    {
        $root=dirname(__DIR__,2);$rows=[];
        foreach(require $root.'/config/information-pages.php' as $p)$rows[]=['kind'=>'page','key'=>self::key('page',$p->originalPath),'label'=>$p->h1,'path'=>$p->originalPath,'base'=>['title'=>$p->title,'h1'=>$p->h1,'lead'=>$p->lead??'','body_text'=>ContentBlocks::encode(ContentBlocks::fromSections($p->sections))]];
        foreach (ServiceCatalog::pages() as $path=>$base) {
            $rows[]=['kind'=>'page','key'=>self::key('page',$path),'label'=>$base['title'],'path'=>$path,'base'=>$base];
        }
        $blog=new BlogCatalog($root.'/resources/content/blog.json');
        foreach($blog->posts as $p)$rows[]=['kind'=>'post','key'=>self::key('post',$p['path']),'label'=>$p['h1'],'path'=>$p['path'],'base'=>['title'=>$p['title'],'h1'=>$p['h1'],'body_text'=>ContentBlocks::encode($p['blocks'])]];
        foreach($blog->categories as $c)$rows[]=['kind'=>'blog_category','key'=>self::key('blog_category',$c['path']),'label'=>$c['name'],'path'=>$c['path'],'base'=>['title'=>$c['name'],'body_text'=>'']];
        $homeDefaults=require $root.'/config/home-content.php';
        foreach(['hero'=>'Главная: Hero и кнопки','layout'=>'Главная: видимость блоков'] as $kind=>$label)$rows[]=['kind'=>$kind,'key'=>self::key($kind,'home'),'label'=>$label,'path'=>'/','base'=>$homeDefaults[$kind]];
        return $rows;
    }
    public static function definition(string $kind,string $key):?array{foreach(self::definitions() as $row)if($row['kind']===$kind&&$row['key']===$key)return $row;return null;}
    public static function empty(string $kind):array{return ['title'=>'','body_text'=>'','author'=>'','source_note'=>'','confirmed'=>false,'position'=>0];}
}
