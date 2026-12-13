<?php
declare(strict_types=1);

namespace Denors\Controllers;

use Denors\Http\Response;
use Denors\Support\View;
use Denors\Support\SiteUrl;

final readonly class HomeController
{
    public function __construct(private View $view, private SiteUrl $siteUrl=new SiteUrl(),private ?\Denors\Content\ContentStore $content=null) {}

    public function __invoke(): Response
    {
        return new Response($this->view->render('pages/home',['canonical'=>$this->siteUrl->origin,'homeContent'=>$this->content?->home()]));
    }
}
