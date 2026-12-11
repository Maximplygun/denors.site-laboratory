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
    public function show(string $uri=''):Response
    {
        parse_str((string)parse_url($uri,PHP_URL_QUERY),$query);
        return ($query['view']??'')==='modal'?$this->fragment($this->flow->summary()):new Response($this->view->render('pages/estimate',$this->flow->summary()));
    }
    private function fragment(array $data,int $status=200,bool $saved=false):Response
    {
        return new Response(json_encode(['html'=>$this->view->render('components/estimate-body',$data),'saved'=>$saved],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),$status,['Content-Type'=>'application/json; charset=UTF-8']);
    }
    public function change(array $post):Response
    {
        if(!$this->flow->validToken($post['csrf']??null))return $this->error('Сессия формы устарела. Проверьте данные и повторите действие.',$post,403);
        try{
            if(($post['action']??'')==='submit'){$this->flow->submit($post);return ($post['presentation']??'')==='modal'?$this->fragment(['receipt'=>$this->flow->receipt()],200,true):new Response('',303,['Location'=>'/estimate-received/']);}
            $this->flow->change($post);return ($post['presentation']??'')==='modal'?$this->fragment($this->flow->summary()):new Response('',303,['Location'=>'/estimate/']);
        }catch(\InvalidArgumentException $e){return $this->error($e->getMessage(),$post,422,$e instanceof ValidationException?$e->errors:[]);}
    }
    private function error(string $message,array $values,int $status,array $fields=[]):Response
    {
        $data=$this->flow->summary()+['error'=>$message,'values'=>$values,'fieldErrors'=>$fields];
        return ($values['presentation']??'')==='modal'?$this->fragment($data,$status):new Response($this->view->render('pages/estimate',$data),$status);
    }
    public function receipt():Response
    {
        $receipt=$this->flow->receipt();return $receipt?new Response($this->view->render('pages/estimate',['receipt'=>$receipt])):new Response('',404);
    }
}
