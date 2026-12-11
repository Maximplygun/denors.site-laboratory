<?php
declare(strict_types=1);
namespace Denors\Controllers;
use Denors\Commerce\ValidationException;
use Denors\Estimate\EstimateFlow;
use Denors\Http\Response;
use Denors\Support\View;

final readonly class EstimateController
{
    public function __construct(private View $view,private EstimateFlow $flow){}
    public function show():Response{return new Response($this->view->render('pages/estimate',$this->flow->summary()));}
    public function change(array $post):Response
    {
        if(!$this->flow->validToken($post['csrf']??null))return $this->error('Сессия формы устарела. Проверьте данные и повторите действие.',$post,403);
        try{
            if(($post['action']??'')==='submit'){$this->flow->submit($post);return new Response('',303,['Location'=>'/estimate-received/']);}
            $this->flow->change($post);return new Response('',303,['Location'=>'/estimate/']);
        }catch(\InvalidArgumentException $e){return $this->error($e->getMessage(),$post,422,$e instanceof ValidationException?$e->errors:[]);}
    }
    private function error(string $message,array $values,int $status,array $fields=[]):Response{return new Response($this->view->render('pages/estimate',$this->flow->summary()+['error'=>$message,'values'=>$values,'fieldErrors'=>$fields]),$status);}
    public function receipt():Response
    {
        $receipt=$this->flow->receipt();return $receipt?new Response($this->view->render('pages/estimate',['receipt'=>$receipt])):new Response('',404);
    }
}
