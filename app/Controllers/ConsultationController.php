<?php
declare(strict_types=1);
namespace Denors\Controllers;

use Denors\Admin\RequestDesk;
use Denors\Commerce\{Cart,Customer,ProductSelection,SessionStore,ValidationException};
use Denors\Http\Response;

final readonly class ConsultationController
{
    public const TYPES = [
        'callback'=>'Обратный звонок', 'consultation'=>'Консультация',
        'product_question'=>'Вопрос по товару', 'service_question'=>'Вопрос об услуге',
    ];

    public function __construct(private SessionStore $session, private RequestDesk $desk,
        private ProductSelection $products, private string $origin, private ?\Denors\Content\ContentStore $content=null) {}

    public function form(string $uri): array
    {
        $csrf = $this->session->get('consultation_csrf');
        if (!$csrf) {
            $csrf = bin2hex(random_bytes(32));
            $this->session->set('consultation_csrf',$csrf);
        }
        // Keep only the path, never query parameters, contact details or receipt tokens.
        $path = explode('?', $uri, 2)[0];
        if (!str_starts_with($path,'/') || !mb_check_encoding($path,'UTF-8') || strlen($path)>2048) $path='/';
        $key = bin2hex(random_bytes(32));
        $pages = $this->session->get('consultation_pages',[]);
        $pages[$key] = $this->origin.$path;
        $this->session->set('consultation_pages', array_slice($pages,-40,null,true));
        return ['csrf'=>$csrf,'submission_key'=>$key];
    }

    private function reply(int $status,string $message,array $errors=[]): Response
    {
        return new Response(json_encode(['saved'=>$status===200,'message'=>$message,'errors'=>$errors],
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),$status,['Content-Type'=>'application/json; charset=UTF-8']);
    }

    public function submit(array $post): Response
    {
        $csrf = $this->session->get('consultation_csrf');
        $key = $post['submission_key'] ?? null;
        $pages = $this->session->get('consultation_pages',[]);
        if (!is_string($csrf) || !is_string($post['csrf'] ?? null) || !hash_equals($csrf,$post['csrf'])
            || !is_string($key) || !isset($pages[$key])) {
            return $this->reply(403,'Форма устарела. Обновите страницу.');
        }
        $source = $pages[$key];
        $attempt = $post['attempt'] ?? '';
        if (!is_string($attempt) || !preg_match('/^[a-f0-9]{32}$/D',$attempt)) return $this->reply(422,'Обновите форму.');
        $key = hash('sha256',$key.$attempt);
        $success = 'Тестовое обращение сохранено. Уведомление менеджеру не отправлялось.';
        $saved = $this->session->get('consultation_saved',[]);
        if (isset($saved[$key])) return $this->reply(200,$success);
        $times = array_filter($this->session->get('consultation_times',[]),static fn($t)=>$t>time()-600);
        if (count($times)>=5) return $this->reply(429,'Слишком много обращений. Повторите позже.');
        try {
            $customer = Customer::fromArray($post);
            $type = $post['type'] ?? null;
            if (!is_string($type) || !isset(self::TYPES[$type])) throw new \InvalidArgumentException();
            $context = ['type'=>$type,'source'=>$source];
            if ($type === 'product_question') {
                $id = Cart::productId($post['product_id'] ?? null);
                $product = $this->products->items([$id=>1])[0];
                if (!$product['original_path']) throw new \InvalidArgumentException();
                $context['product'] = ['id'=>$id,'name'=>$product['name'],'sku'=>$product['sku'],
                    'url'=>$this->origin.$product['original_path']];
            }
            if ($type === 'service_question') {
                $services = require dirname(__DIR__,2).'/config/estimate-services.php';
                $service = $post['service'] ?? '';
                $page = \Denors\Content\ServiceCatalog::pages($this->content)[substr($source,strlen($this->origin))] ?? null;
                if ($page && $page['slug'] !== '') {
                    if ($service !== $page['slug']) throw new \InvalidArgumentException();
                    $services = [$service=>['name'=>$page['title']]];
                    $context['service_id'] = $service;
                }
                if (!is_string($service) || !isset($services[$service])) throw new \InvalidArgumentException();
                $context['service'] = $services[$service]['name'];
            }
            $this->desk->saveTestInquiry($key,$customer,$context);
        } catch (ValidationException $e) {
            return $this->reply(422,'Проверьте заполнение формы.',$e->errors);
        } catch (\InvalidArgumentException) {
            return $this->reply(422,'Проверьте данные обращения.');
        } catch (\Throwable $e) {
            error_log('Consultation save failed: '.get_class($e));
            return $this->reply(503,'Не удалось сохранить обращение. Повторите попытку.');
        }
        $times[] = time();
        $saved[$key] = true;
        $this->session->set('consultation_saved',array_slice($saved,-40,null,true));
        $this->session->set('consultation_times',$times);
        return $this->reply(200,$success);
    }
}
