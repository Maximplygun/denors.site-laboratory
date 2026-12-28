<?php
declare(strict_types=1);
namespace Denors\Seo;
use PDO;
use Denors\Content\{ContentStore,BlogCatalog};
use Denors\Catalog\{CatalogChanges,OriginalPath};
use Denors\Import\ProductRepository;

/** Existing, published routes only. Does not publish or normalize a URL. */
final readonly class SeoRegistry
{
    public const KINDS=['page'=>'Страницы','product'=>'Товары','category'=>'Категории товаров','blog'=>'Блог'];
    public function __construct(private PDO $pdo,private ?ContentStore $content=null){}
    public function entries():array
    {
        $rows=[];
        $add=static function(string $path,string $kind,string $label,string $title,?string $description)use(&$rows):void{
            OriginalPath::validate($path);$key=SeoStore::key($path);
            if(isset($rows[$key]))throw new \RuntimeException('Duplicate SEO route.');
            $rows[$key]=['key'=>$key,'path'=>$path,'kind'=>$kind,'label'=>$label,'base'=>['title'=>$title,'description'=>$description??'','body_text'=>'']];
        };
        $add('/','page','Главная','Системы безопасности в Донецке — Денорс','Денорс: системы видеонаблюдения, сигнализации и контроля доступа в Донецке. Продажа оборудования, монтаж и техническое обслуживание.');
        $add('/shop/','page','Магазин',\Denors\Seo\SeoMetadata::SHOP_TITLE,\Denors\Seo\SeoMetadata::SHOP_DESCRIPTION);
        foreach (\Denors\Content\ServiceCatalog::pages($this->content) as $path=>$service) {
            $add($path,'page',$service['h1'],$service['title'],$service['lead']);
        }
        foreach(require dirname(__DIR__,2).'/config/information-pages.php' as $base){$p=$this->content?->information($base)??$base;$add($p->originalPath,'page',$p->h1,$p->title,$p->description);}
        $blog=new BlogCatalog(dirname(__DIR__,2).'/resources/content/blog.json',$this->content);
        $add('/blog/','blog','Блог','Блог — Денорс',null);
        foreach($blog->categories as $c)$add($c['path'],'blog',$c['name'],$c['name'].' — Денорс',null);
        foreach($blog->posts as $p)$add($p['path'],'blog',$p['h1'],$p['title'],$p['description']);
        foreach((new ProductRepository($this->pdo))->categories() as $c)if(!empty($c['original_path']))$add($c['original_path'],'category',$c['name'],$c['seo_title']??$c['name'].' — Денорс',$c['seo_description']??null);
        $changes=new CatalogChanges($this->pdo);$changes->records();
        foreach ($this->pdo->query('SELECT source_id,name,original_path,seo_title,seo_description FROM denors_products') as $p) {
            $p=$changes->apply('product',(string)$p['source_id'],$p);
            $editor=$p['editor']??[];
            if (!($editor['published']??true)) continue;
            $add($p['original_path'],'product',$p['name'],($editor['manual_title']??'') ?: ($p['seo_title'] ?: $p['name']),
                ($editor['manual_description']??'') ?: $p['seo_description']);
        }
        return $rows;
    }
    public static function normalized(string $text):string{return mb_strtolower(preg_replace('/\s+/u',' ',trim($text)));}
}
