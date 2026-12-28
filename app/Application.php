<?php
declare(strict_types=1);

namespace Denors;

use Denors\Http\Response;
use Denors\Controllers\HomeController;
use Denors\Routing\Router;
use Denors\Support\View;

final readonly class Application
{
    private Router $router;
    private View $view;
    private \Denors\Admin\AdminUi $adminUi;

    public function __construct(string $viewDirectory, ?\Denors\Import\ProductRepository $products = null, string $baseUrl='https://denors.site-laboratory.ru', ?\Denors\Commerce\CartFlow $commerce=null, ?\Denors\Estimate\EstimateFlow $estimates=null, ?\Denors\Support\ContactChannels $contacts=null, bool $estimateTestMode=true, ?\Denors\Admin\AdminAuth $admin=null, ?\Denors\Admin\CatalogEditor $catalogEditor=null, ?\Denors\Content\ContentStore $content=null, ?\Denors\Admin\ContentEditor $contentEditor=null, ?\Denors\Admin\RequestDesk $requestDesk=null, ?\Denors\Admin\ContactSettings $contactSettings=null, ?\Denors\Seo\SeoStore $seo=null, ?\Denors\Admin\SeoEditor $seoEditor=null, ?\Denors\Admin\AdminOverview $adminOverview=null, ?\Denors\Controllers\ConsultationController $consultation=null, string $environment='staging')
    {
        $this->adminUi=new \Denors\Admin\AdminUi($adminOverview);
        $informationPages = require dirname(__DIR__).'/config/information-pages.php';
        $navigationPages=$content===null?$informationPages:array_map($content->information(...),$informationPages);
        $productOptions = ($contactSettings?->current()['values']['product_page'] ?? []) + \Denors\Admin\ContactSettings::PRODUCT_DEFAULTS;
        $navigationCategories = $products?->categories() ?? [];
        $metrics = $products?->categoryOverview($navigationCategories) ?? [];
        $visible = (new \Denors\Catalog\CategoryTree($navigationCategories))->visible($metrics);
        $servicePages = \Denors\Content\ServiceCatalog::pages($content);
        $this->view = new View($viewDirectory, ['servicePages'=>$servicePages,'consultation'=>$consultation,'navigationCategories'=>$visible->categories,
            'headerSections'=>static function () use ($content): array {
                $layout = ($content?->published('layout', \Denors\Content\ContentRegistry::key('layout','home')) ?? [])
                    + (require dirname(__DIR__).'/config/home-content.php')['layout'];
                return [
                    'services'=>\Denors\Content\ServiceCatalog::ROOT,
                    'projects'=>$layout['projects'] && $content?->collection('project',1) ? '/#home-content-projects' : null,
                ];
            },'cartCount'=>static fn()=>array_sum($commerce?->cart() ?? []),'adminUi'=>$this->adminUi,'seoStore'=>$seo,'adminSeoEnabled'=>$admin!==null&&$seoEditor!==null,'adminRequestsEnabled'=>$admin!==null&&$requestDesk!==null&&$contactSettings!==null,'mobilePanelEnabled'=>$contactSettings?->current()['values']['mobile_panel']??true,'adminContentEnabled'=>$admin!==null&&$contentEditor!==null,'adminCatalogEnabled'=>$admin!==null&&$catalogEditor!==null,'estimateTestMode'=>$estimateTestMode,'catalogEnabled'=>$products !== null,'commerceEnabled'=>$commerce!==null,'estimatesEnabled'=>$estimates!==null,'informationPages'=>$navigationPages,'contactChannels'=>$contactSettings?->channels()??$contacts??\Denors\Support\ContactChannels::defaults()]);
        $siteUrl=new \Denors\Support\SiteUrl($baseUrl);
        $this->router = new Router();
        if($admin!==null){
            $controller=new \Denors\Controllers\AdminController($this->view,$admin,$requestDesk);
            $this->router->add('GET','/admin/',fn():Response=>$controller->dashboard());
            $this->router->add('GET','/admin/login/',fn():Response=>$controller->login());
            $this->router->add('POST','/admin/login/',fn(string $uri,array $post):Response=>$controller->login($post,true));
            $this->router->add('POST','/admin/logout/',fn(string $uri,array $post):Response=>$controller->logout($post));
            $this->router->add('GET','/admin/security/',fn():Response=>$controller->dashboard(true));
            if($seoEditor!==null){
                $seoController=new \Denors\Controllers\AdminSeoController($this->view,$admin,$seoEditor,$siteUrl);
                $this->router->add('GET','/admin/seo/',fn(string $uri):Response=>$seoController->handle($uri));
                $this->router->add('POST','/admin/seo/',fn(string $uri,array $post):Response=>$seoController->handle($uri,$post,true));
            }
            if($requestDesk!==null&&$contactSettings!==null){
                $requests=new \Denors\Controllers\AdminRequestsController($this->view,$admin,$requestDesk,$contactSettings);
                foreach(['requests'=>'/admin/requests/','settings'=>'/admin/contact-settings/'] as $section=>$path){
                    $this->router->add('GET',$path,fn(string $uri):Response=>$requests->handle($section,$uri));
                    $this->router->add('POST',$path,fn(string $uri,array $post):Response=>$requests->handle($section,$uri,$post,true));
                }
            }
            if($contentEditor!==null){
                $editor=new \Denors\Controllers\AdminContentController($this->view,$admin,$contentEditor);
                $this->router->add('GET','/admin/content/',fn(string $uri):Response=>$editor->handle($uri));
                $this->router->add('POST','/admin/content/',fn(string $uri,array $post):Response=>$editor->handle($uri,$post,true));
            }
            if($catalogEditor!==null){
                $catalog=new \Denors\Controllers\AdminCatalogController($this->view,$admin,$catalogEditor);
                foreach(['products','categories','manufacturers'] as $section){
                    $this->router->add('GET','/admin/'.$section.'/',fn(string $uri):Response=>$catalog->handle($section,$uri));
                    $this->router->add('POST','/admin/'.$section.'/',fn(string $uri,array $post):Response=>$catalog->handle($section,$uri,$post,true));
                }
            }
        }
        if ($consultation) {
            $this->router->add('POST','/consultation/',fn(string $uri,array $post):Response=>$consultation->submit($post));
        }
        $homeController = new HomeController($this->view,$siteUrl,$content);
        $this->router->add('GET', '/', $homeController(...));
        foreach ($servicePages as $path=>$service) {
            $this->router->add('GET',$path,fn(): Response => new Response(
                $this->view->render('pages/services',['servicePage'=>$service,'siteUrl'=>$siteUrl])
            ));
        }
        foreach ($informationPages as $page) {
            $this->router->add('GET', $page->originalPath, fn (): Response => new Response(
                $this->view->render('pages/information', ['page'=>$content?->information($page)??$page, 'siteUrl'=>$siteUrl,'publishedReviews'=>$page->originalPath==='/reviews/'?($content?->collection('review')??[]):[]])
            ));
        }
        $blogCatalog = new \Denors\Content\BlogCatalog(dirname(__DIR__).'/resources/content/blog.json',$content);
        $blog = new \Denors\Controllers\BlogController($this->view, $siteUrl, $blogCatalog);
        $this->router->add('GET', '/blog/', fn(string $uri): Response => $blog->listing(null,$uri));
        foreach ($blogCatalog->categories as $category) {
            $slug = $category['slug'];
            $this->router->add('GET', $category['path'], fn(string $uri): Response => $blog->listing($slug,$uri));
        }
        foreach ($blogCatalog->posts as $path=>$post) {
            $this->router->add('GET', $path, fn(): Response => $blog->article($path));
        }
        foreach (require dirname(__DIR__).'/config/blog-redirects.php' as $source=>$target) {
            $this->router->add('GET', $source, static function(string $uri) use ($target): Response {
                $query = explode('?', $uri, 2)[1]??'';
                return new Response('', 301, ['Location'=>$target.($query===''?'':'?'.$query)]);
            });
        }
        if ($products !== null) {
            $catalog = new \Denors\Controllers\CatalogController($this->view,$products,$siteUrl,$commerce,$estimates,$navigationCategories,$metrics,$environment);
            $this->router->add('GET','/shop/',$catalog(...));
            $this->router->add('GET','/shop/suggest/', $catalog->suggest(...));
            foreach($navigationCategories as $row)if(!empty($row['original_path'])){
                $key=$row['key'];
                $this->router->add('GET',$row['original_path'],fn(string $uri):Response=>$catalog($uri,$key));
            }
            $productRows=$products->paths();
            foreach ($productRows as $row) {
                $id = (int)$row['source_id'];
                $canonical=$siteUrl->absolute($row['original_path']);
                $this->router->add('GET',$row['original_path'],function(string $uri) use ($products,$id,$navigationCategories,$productOptions,$canonical,$commerce,$estimates,$environment): Response {
                    $product=$products->get($id);
                    $productRobots=$environment==='production' && !str_contains($uri,'?')
                        ? (empty($product->editor['robots'])?'index, follow':'noindex, follow') : 'noindex, nofollow';
                    $context=$products->productContext($id,$navigationCategories,$productOptions['related_count']);
                    $context+=compact('product','productOptions','canonical','productRobots')+[
                        'productId'=>$id,'csrf'=>$commerce?->token(),'estimateCsrf'=>$estimates?->token()
                    ];
                    return new Response($this->view->render('pages/product',$context),200,$productRobots==='noindex, nofollow'?[]:['X-Robots-Tag'=>$productRobots]);
                });
            }
            $productPaths=array_column($productRows,'original_path');
            foreach((require dirname(__DIR__).'/config/legacy-redirects.php')+$products->approvedRedirects($productRows) as $source=>$target){
                if(!in_array($target,$productPaths,true))continue;
                $this->router->add('GET',$source,static function(string $uri)use($target):Response{
                    $query=explode('?',$uri,2)[1]??'';
                    return new Response('',301,['Location'=>$target.($query===''?'':'?'.$query)]);
                });
            }
            if ($estimates!==null) {
                $estimate=new \Denors\Controllers\EstimateController($this->view,$estimates,$products);
                $this->router->add('GET','/estimate/',fn(string $uri):Response=>$estimate->show($uri));
                $this->router->add('POST','/estimate/',fn(string $uri,array $post):Response=>$estimate->change($post));
                $this->router->add('GET','/estimate-received/',$estimate->receipt(...));
            }
            if($commerce!==null){
                $cart=new \Denors\Controllers\CartController($this->view,$commerce);
                $this->router->add('GET','/cart/',$cart->cart(...));
                $this->router->add('POST','/cart/',fn(string $uri,array $post):Response=>$cart->change($post));
                $this->router->add('GET','/checkout/',$cart->checkout(...));
                $this->router->add('POST','/checkout/',fn(string $uri,array $post):Response=>$cart->submit($post));
                $this->router->add('GET','/order-received/',$cart->receipt(...));
            }
        }
    }

    public function handle(string $method, string $requestUri, array $post=[]): Response
    {
        $this->adminUi->context($requestUri);
        $headers = [
            'Content-Type' => 'text/html; charset=UTF-8',
            'X-Robots-Tag' => 'noindex, nofollow, noarchive',
        ] + Response::SECURITY_HEADERS;
        $response = $this->router->dispatch($method, $requestUri,$post);
        $body = $response->status === 404
            ? $this->view->render('errors/not-found')
            : $response->body;
        return new Response($body, $response->status, $response->headers + $headers);
    }
}
