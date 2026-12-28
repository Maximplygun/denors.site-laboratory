<?php
declare(strict_types=1);
namespace Denors\Admin;
use Denors\Content\ContentRegistry;

/** Request-scoped shell state, separate from authentication and business services. */
final class AdminUi
{
    private string $uri='/admin/';
    public function __construct(private readonly ?AdminOverview $overview=null){}
    public function context(string $uri):void{$this->uri=$uri;}
    public function prepare(array $data):array
    {
        if(!isset($data['user']))return $data;
        $role=$data['user']['role'];$manager=in_array($role,['administrator','manager'],true);$editor=in_array($role,['administrator','editor'],true);
        $catalog=(bool)($data['adminCatalogEnabled']??false);$content=(bool)($data['adminContentEnabled']??false);$requests=$manager&&($data['adminRequestsEnabled']??false);
        $path=parse_url($this->uri,PHP_URL_PATH);parse_str((string)parse_url($this->uri,PHP_URL_QUERY),$query);
        if($path==='/admin/content/')$query+=['type'=>'page'];
        $counts=['products'=>null,'requests'=>[]];$widgetErrors=[];
        if($this->overview)try{$counts=$this->overview->counts($catalog,$requests&&!isset($data['requestSummary']));if(isset($data['requestSummary']))$counts['requests']=$data['requestSummary'];}catch(\PDOException){$widgetErrors['counts']='Не удалось получить показатели. Обновите страницу.';}
        $nav=[];$item=static fn($label,$href,$icon,$badge=0)=>compact('label','href','icon','badge');
        $nav[]=['label'=>'Главная панель','icon'=>'grid','items'=>[$item('Обзор','/admin/','grid')]];
        if($catalog)$nav[]=['label'=>'Каталог','icon'=>'box','items'=>[$item('Товары','/admin/products/','box'),$item('Категории товаров','/admin/categories/','folder'),$item('Производители','/admin/manufacturers/','building'),$item('Атрибуты','/admin/products/?attributes=1','folder')]];
        if($content){
            $pages=[$item('Главная','/admin/content/?type=hero&key='.ContentRegistry::key('hero','home'),'home'),$item('Блоки главной','/admin/content/?type=layout&key='.ContentRegistry::key('layout','home'),'grid')];
            foreach(ContentRegistry::definitions() as $d)if($d['kind']==='page'&&$d['path']!=='/reviews/')$pages[]=$item($d['label'],'/admin/content/?type=page&key='.$d['key'],'file');
            $pages[]=$item('Все страницы','/admin/content/?type=page','file');$nav[]=['label'=>'Страницы','icon'=>'file','items'=>$pages];
            $nav[]=['label'=>'Блог','icon'=>'book','items'=>[$item('Категории блога','/admin/content/?type=blog_category','folder'),$item('Статьи блога','/admin/content/?type=post','book')]];
            $nav[]=['label'=>'Отзывы','icon'=>'star','items'=>[$item('Все отзывы','/admin/content/?type=review','star'),$item('Страница отзывов','/admin/content/?type=page&key='.ContentRegistry::key('page','/reviews/'),'file')]];
            $nav[]=['label'=>'Услуги и проекты','icon'=>'tool','items'=>[$item('Услуги','/admin/content/?type=service','tool'),$item('Проекты','/admin/content/?type=project','building')]];
        }
        if($requests){$items=[];foreach(RequestDesk::KINDS as $type=>$label)$items[]=$item($label,'/admin/requests/?type='.$type,'inbox',(int)($counts['requests'][$type]['counts']['new']??0));$nav[]=['label'=>'Заявки','icon'=>'inbox','items'=>$items];}
        $settings=[];if($role==='administrator'&&($data['adminRequestsEnabled']??false))$settings[]=$item('Настройки связи','/admin/contact-settings/','settings');
        if($editor&&($data['adminSeoEnabled']??false))$settings[]=$item('SEO','/admin/seo/','search');
        if($role==='administrator')$settings[]=$item('Журнал безопасности','/admin/security/','shield');
        if($settings)$nav[]=['label'=>'Настройки','icon'=>'settings','items'=>$settings];
        foreach($nav as &$group){$group['active']=false;$group['badge']=0;foreach($group['items'] as &$link){parse_str((string)parse_url($link['href'],PHP_URL_QUERY),$params);$active=parse_url($link['href'],PHP_URL_PATH)===$path;foreach($params as $key=>$v)$active=$active&&($query[$key]??($key==='type'&&$path==='/admin/requests/'?'order':null))===$v;if($params===[]&&$path==='/admin/content/')$active=false;
                if($path==='/admin/content/'&&isset($query['key'])&&!isset($params['key']))$active=false;
                if($path==='/admin/products/'&&isset($query['attributes'])&&!isset($params['attributes']))$active=false;
                $link['active']=$active;$group['active']=$group['active']||$active;$group['badge']+=$link['badge'];}unset($link);}unset($group);
        if($this->overview&&isset($data['products']))try{$data['adminProductImages']=$this->overview->images(array_column($data['products'],'source_id'));}catch(\PDOException){$data['adminProductImages']=[];}
        $widgets=[];
        if($this->overview&&$path==='/admin/'&&!isset($data['events'])){
            $tab=is_string($query['tab']??null)&&isset(RequestDesk::KINDS[$query['tab']])?$query['tab']:'';
            foreach(['latestRequests'=>$requests?fn()=>$this->overview->requests($tab):null,'latestInquiries'=>$requests?fn()=>$this->overview->requests('inquiry',5):null,'latestProducts'=>$catalog?fn()=>$this->overview->products():null,'latestPosts'=>$content?fn()=>$this->overview->posts():null,'latestReviews'=>$content?fn()=>$this->overview->reviews():null] as $key=>$fetch){if(!$fetch)continue;try{$widgets[$key]=$fetch();}catch(\PDOException){$widgetErrors[$key]='Не удалось загрузить данные. Обновите страницу.';}}
            $widgets['requestTab']=$tab;
        }
        return $data+['adminUri'=>$this->uri,'adminNavigation'=>$nav,'adminCounts'=>$counts,'adminWidgets'=>$widgets,'adminWidgetErrors'=>$widgetErrors,'adminIsManager'=>$manager,'adminIsEditor'=>$editor];
    }
}
