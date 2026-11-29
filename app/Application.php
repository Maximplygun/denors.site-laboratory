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

    public function __construct(string $viewDirectory, ?\Denors\Import\ProductRepository $products = null, string $baseUrl='https://denors.site-laboratory.ru')
    {
        $this->view = new View($viewDirectory, ['catalogEnabled'=>$products !== null]);
        $this->router = new Router();
        $home = new HomeController($this->view);
        $this->router->add('GET', '/', $home(...));
        if ($products !== null) {
            $catalog = new \Denors\Controllers\CatalogController($this->view,$products,new \Denors\Support\SiteUrl($baseUrl));
            $this->router->add('GET','/shop/',$catalog(...));
            foreach($products->categories() as $row)if(!empty($row['original_path'])){
                $key=$row['key'];
                $this->router->add('GET',$row['original_path'],fn(string $uri):Response=>$catalog($uri,$key));
            }
            foreach ($products->paths() as $row) {
                $id = (int)$row['source_id'];
                $this->router->add('GET', $row['original_path'], fn (): Response => new Response($this->view->render('pages/product', ['product'=>$products->get($id)])));
            }
        }
    }

    public function handle(string $method, string $requestUri): Response
    {
        $headers = [
            'Content-Type' => 'text/html; charset=UTF-8',
            'X-Robots-Tag' => 'noindex, nofollow, noarchive',
            'Cache-Control' => 'no-store',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
        ];
        $response = $this->router->dispatch($method, $requestUri);
        $body = $response->status === 404
            ? $this->view->render('errors/not-found')
            : $response->body;
        return new Response($body, $response->status, $response->headers + $headers);
    }
}
