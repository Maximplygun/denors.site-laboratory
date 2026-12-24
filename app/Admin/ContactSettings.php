<?php
declare(strict_types=1);
namespace Denors\Admin;

use Denors\Support\ContactChannels;
use Denors\Commerce\ValidationException;
use PDO;

final readonly class ContactSettings
{
    public const PRODUCT_COPY = [
        'help_title' => 'Нужна помощь с подбором оборудования?',
        'help_text' => 'Поможем подобрать оборудование для вашего объекта и подготовим ориентировочную смету с учётом необходимых услуг.',
        'banner_title' => 'Нужна система безопасности под ключ?',
        'banner_text' => 'Подберём оборудование, подготовим смету, согласуем монтаж и техническое обслуживание.',
        'estimate_label' => 'Рассчитать смету',
        'contact_label' => 'Связаться с менеджером',
    ];
    public const PRODUCT_DEFAULTS = self::PRODUCT_COPY + [
        'show_help' => true, 'show_banner' => true, 'related_count' => 4,
    ];

    public const LABELS=['phone1'=>'Основной телефон','phone2'=>'Второй телефон','email'=>'Почта','telegram'=>'Telegram','max'=>'MAX','vk'=>'ВКонтакте'];
    public function __construct(private PDO $pdo,private ContactChannels $defaults){}
    public function current():array
    {
        $row=$this->pdo->query('SELECT settings_json,version FROM denors_contact_settings WHERE id=1')->fetch(PDO::FETCH_ASSOC);
        if($row)return ['values'=>json_decode($row['settings_json'],true,flags:JSON_THROW_ON_ERROR),'version'=>(int)$row['version']];
        $values=array_fill_keys(array_keys(self::LABELS),'');$phones=0;
        foreach($this->defaults->channels as $channel){$href=$channel['href'];
            if(str_starts_with($href,'tel:')&&$phones<2)$values['phone'.(++$phones)]=substr($href,4);
            elseif(str_starts_with($href,'mailto:'))$values['email']=substr($href,7);
            else foreach(['telegram'=>'Telegram','max'=>'MAX','vk'=>'ВКонтакте'] as $key=>$label)if($channel['label']===$label)$values[$key]=$href;
        }
        return ['values'=>$values+['mobile_panel'=>true],'version'=>0];
    }
    public static function fields(array $post):array
    {
        $values=[];
        foreach(self::LABELS as $key=>$label){
            $value=RequestDesk::text($post,$key,500);
            if($value!==''){
                if(str_starts_with($key,'phone')&&!preg_match('/\A\+[0-9]{10,15}\z/',$value))throw new ValidationException([$key=>'Формат: + и от 10 до 15 цифр.']);
                if($key==='email'&&(strlen($value)>254||!filter_var($value,FILTER_VALIDATE_EMAIL)))throw new ValidationException([$key=>'Проверьте почту.']);
                if (in_array($key, ['telegram','max','vk'], true) && !ContactChannels::validMessenger($label, $value)) {
                    $hint = ['telegram'=>' на t.me', 'max'=>' на max.ru', 'vk'=>''];
                    throw new ValidationException([$key=>'Укажите HTTPS-ссылку на профиль'.$hint[$key].'.']);
                }
            }
            $values[$key]=$value;
        }
        if(!array_filter($values))throw new ValidationException(['email'=>'Оставьте хотя бы один действующий канал связи.']);
        if(!in_array($post['mobile_panel']??'0',['0','1'],true))throw new ValidationException(['mobile_panel'=>'Проверьте настройку панели.']);
        return $values+['mobile_panel'=>($post['mobile_panel']??'0')==='1'];
    }
    public function channels():ContactChannels
    {
        $state=$this->current();if($state['version']===0)return $this->defaults;
        $channels=[];foreach(self::LABELS as $key=>$label){$value=$state['values'][$key];if($value==='')continue;
            if (in_array($key, ['telegram','max','vk'], true) && !ContactChannels::validMessenger($label, $value)) continue;
            $channels[]=['label'=>str_starts_with($key,'phone')||$key==='email'?$value:$label,'href'=>str_starts_with($key,'phone')?'tel:'.$value:($key==='email'?'mailto:'.$value:$value)];
        }
        return new ContactChannels($channels);
    }
    public function history():array
    {
        return $this->pdo->query('SELECT actor_id,before_json,after_json,created_at FROM denors_contact_revisions ORDER BY id DESC LIMIT 50')->fetchAll(PDO::FETCH_ASSOC);
    }
    public function save(array $post,int $actor):void
    {
        $values=self::fields($post);$version=RequestDesk::version($post['version']??null);
        if((int)$this->pdo->query("SELECT GET_LOCK('denors_contact_settings',0)")->fetchColumn()!==1)throw new \DomainException('Настройки сейчас сохраняются. Повторите действие.');
        try{
            $this->pdo->beginTransaction();$q=$this->pdo->prepare('SELECT role,active FROM denors_admin_users WHERE id=? FOR UPDATE');$q->execute([$actor]);$user=$q->fetch(PDO::FETCH_ASSOC);
            if(!$user||!(int)$user['active']||$user['role']!=='administrator')throw new \UnexpectedValueException('Изменение контактов доступно администратору.');
            $old=$this->current();if($old['version']!==$version)throw new \DomainException('Настройки уже изменены. Откройте актуальную форму.');
            $options = ($old['values']['product_page'] ?? []) + self::PRODUCT_DEFAULTS;
            if (isset($post['product_page'])) {
                $input = $post['product_page'];
                if (!is_array($input)) throw new \DomainException('Проверьте параметры карточки.');
                foreach (self::PRODUCT_COPY as $key => $default) {
                    $text = RequestDesk::text($input, $key, str_ends_with($key, '_label') ? 48 : 300);
                    $options[$key] = $text === '' ? $default : $text;
                }
                $count = $input['related_count'] ?? null;
                if (!in_array($count, ['0','1','2','3','4'], true)) throw new \DomainException('Допустимо от 0 до 4 рекомендаций.');
                $options['related_count'] = (int)$count;
                foreach (['show_help', 'show_banner'] as $key) $options[$key] = ($input[$key] ?? '') === '1';
                $values['product_page'] = $options;
            } elseif (isset($old['values']['product_page'])) {
                $values['product_page'] = $options;
            }
            $json=json_encode($values,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
            $q=$this->pdo->prepare('INSERT INTO denors_contact_settings (id,settings_json,version,actor_id,updated_at) VALUES (1,?,?,?,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE settings_json=VALUES(settings_json),version=VALUES(version),actor_id=VALUES(actor_id),updated_at=VALUES(updated_at)');$q->execute([$json,$version+1,$actor]);
            $q=$this->pdo->prepare('INSERT INTO denors_contact_revisions (actor_id,before_json,after_json,created_at) VALUES (?,?,?,UTC_TIMESTAMP())');$q->execute([$actor,json_encode($old['values'],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),$json]);
            (new AdminRepository($this->pdo))->audit('contacts_updated',$actor);$this->pdo->commit();
        }catch(\Throwable $e){if($this->pdo->inTransaction())$this->pdo->rollBack();throw $e;}
        finally{$this->pdo->query("SELECT RELEASE_LOCK('denors_contact_settings')");}
    }
}
