<?php
declare(strict_types=1);
namespace Denors\Controllers;
use Denors\Commerce\CartFlow;
use Denors\Http\Response;
use Denors\Support\View;
final readonly class CartController
{
    public function __construct(private View $view,private CartFlow $flow){}
    public function cart():Response{return new Response($this->view->render('pages/commerce',$this->flow->summary()+['screen'=>'cart']));}
    public function change(array $post):Response
    {
        if(!$this->flow->validToken($post['csrf']??null))return new Response($this->view->render('pages/commerce',$this->flow->summary()+['screen'=>'cart','error'=>'Сессия формы устарела. Проверьте корзину и повторите действие.']),403);
        try {
            $this->flow->change($post);
            if (($post['presentation'] ?? '') === 'product' && ($post['action'] ?? '') === 'add') {
                $result = json_encode(['count'=>array_sum($this->flow->cart())], JSON_THROW_ON_ERROR);
                return new Response($result, 200, ['Content-Type'=>'application/json; charset=UTF-8']);
            }
            return new Response('',303,['Location'=>'/cart/']);
        }
        catch(\InvalidArgumentException $e){return new Response($this->view->render('pages/commerce',$this->flow->summary()+['screen'=>'cart','error'=>$e->getMessage()]),422);}
    }
    public function checkout():Response
    {
        $data=$this->flow->checkout();
        if($data['items']===[]||$data['blocked'])return new Response('',303,['Location'=>'/cart/']);
        return new Response($this->view->render('pages/commerce',$data+['screen'=>'checkout']));
    }
    public function submit(array $post):Response
    {
        if(!$this->flow->validToken($post['csrf']??null))return new Response($this->view->render('pages/commerce',$this->flow->checkout()+['screen'=>'checkout','error'=>'Сессия формы устарела. Проверьте данные и повторите отправку.','values'=>$post]),403);
        try{$this->flow->submit($post);return new Response('',303,['Location'=>'/order-received/']);}
        catch(\InvalidArgumentException $e){return new Response($this->view->render('pages/commerce',$this->flow->checkout()+['screen'=>'checkout','error'=>$e->getMessage(),'values'=>$post,'fieldErrors'=>$e instanceof \Denors\Commerce\ValidationException?$e->errors:[]]),422);}
    }
    public function receipt():Response
    {
        $receipt=$this->flow->receipt();return $receipt?new Response($this->view->render('pages/commerce',['screen'=>'receipt','receipt'=>$receipt])):new Response('Страница не найдена.',404);
    }
}
