<?php
declare(strict_types=1);
namespace Denors\Estimate;
use Denors\Commerce\{Cart,ProductSelection};
use PDO;

final readonly class EstimateRepository
{
    public function __construct(private PDO $pdo) {}
    public function items(array $selection): array {return (new ProductSelection($this->pdo))->items($selection);}

    /** Presentation metadata stays outside the signed price/stock snapshot. */
    public function thumbnails(array $selection):array
    {
        $images=[];
        $query=$this->pdo->prepare("SELECT i.local_path FROM denors_product_images pi JOIN denors_images i ON pi.image_key=i.image_key WHERE pi.source_id=? AND i.download_status='ok' ORDER BY pi.position,pi.role LIMIT 1");
        foreach(array_keys($selection) as $id){$query->execute([$id]);$path=$query->fetchColumn();if(is_string($path)&&str_starts_with($path,'/wp-content/uploads/')&&!str_contains($path,'..'))$images[$id]=$path;}
        return $images;
    }

    public static function hasTask(array $details, array $customer): bool
    {
        $text = ($details['object_details'] ?? '').' '.($customer['comment'] ?? '');
        return preg_match_all('/\p{L}/u', $text) >= 5;
    }
    public function place(array $selection,array $customer,array $details,array $services,string $key,string $signature): string
    {
        $this->pdo->beginTransaction();
        try {
            $q=$this->pdo->prepare('SELECT public_token FROM denors_estimates WHERE submission_key=?');$q->execute([$key]);$existing=$q->fetchColumn();
            if (is_string($existing)) {$this->pdo->commit();return $existing;}
            if (count($selection)>Cart::MAX_LINES) throw new \InvalidArgumentException('Добавьте оборудование в смету.');
            if (!$selection && !$services && !self::hasTask($details,$customer)) {
                throw new \InvalidArgumentException('Выберите услугу или опишите задачу.');
            }
            $items=(new ProductSelection($this->pdo))->items($selection,true);
            foreach ($items as $item) if (in_array($item['stock_status'],['missing','outofstock'],true)) throw new \InvalidArgumentException('В смете есть недоступный товар. Проверьте состав.');
            if (!hash_equals($signature,Cart::signature($items))) throw new \InvalidArgumentException('Цена или наличие изменились. Проверьте смету и повторите отправку.');
            $totals=Cart::totals($items);$token=bin2hex(random_bytes(32));
            $snapshot=['items'=>$items,'services'=>$services,'object'=>$details];
            $q=$this->pdo->prepare('INSERT INTO denors_estimates (public_token,submission_key,customer_name,phone,email,comment,snapshot_json,known_total_kopecks,price_pending,status,created_at) VALUES (?,?,?,?,?,?,?,?,?,?,UTC_TIMESTAMP())');
            $q->execute([$token,$key,$customer['name'],$customer['phone'],$customer['email']!==''?$customer['email']:null,$customer['comment'],json_encode($snapshot,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),$totals['known_total_kopecks'],(int)($totals['price_pending']||$services!==[]||!$selection),'test_new']);
            $this->pdo->commit();return $token;
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            if ($e instanceof \PDOException && $e->getCode()==='23000') {$q=$this->pdo->prepare('SELECT public_token FROM denors_estimates WHERE submission_key=?');$q->execute([$key]);$token=$q->fetchColumn();if(is_string($token))return $token;}
            throw $e;
        }
    }

    public function receipt(string $token): ?array
    {
        $q=$this->pdo->prepare('SELECT id,snapshot_json,known_total_kopecks,price_pending,status FROM denors_estimates WHERE public_token=?');$q->execute([$token]);$row=$q->fetch(PDO::FETCH_ASSOC);
        if (!$row) return null;
        $row['snapshot']=json_decode($row['snapshot_json'],true,flags:JSON_THROW_ON_ERROR);
        $row['known_total_kopecks']=$row['known_total_kopecks']===null?null:(int)$row['known_total_kopecks'];
        return $row;
    }
}
