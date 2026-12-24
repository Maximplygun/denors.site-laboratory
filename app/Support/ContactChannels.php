<?php
declare(strict_types=1);
namespace Denors\Support;

final readonly class ContactChannels
{
    public const ADDRESS = 'ДНР, г. Донецк, ул. Университетская, 28';
    public const HOURS = ['Понедельник — пятница'=>'09:30–16:30','Суббота — воскресенье'=>'Выходной'];

    public function __construct(public array $channels)
    {
        foreach($channels as $channel){
            if(!is_string($channel['label']??null)||trim($channel['label'])==='')throw new \InvalidArgumentException('Contact label required.');
            $href=$channel['href']??'';
            $valid=is_string($href) && (preg_match('/\Atel:\+[0-9]{10,15}\z/',$href) || (str_starts_with($href,'mailto:')&&filter_var(substr($href,7),FILTER_VALIDATE_EMAIL)) || self::https($href));
            if(!$valid)throw new \InvalidArgumentException('Invalid contact URL.');
        }
    }
    public static function defaults():self
    {
        return new self([
            ['label'=>'+7 (949) 373-18-46','href'=>'tel:+79493731846'],
            ['label'=>'+7 (949) 373-18-18','href'=>'tel:+79493731818'],
            ['label'=>'sale@denors.ru','href'=>'mailto:sale@denors.ru'],
        ]);
    }
    public static function fromEnvironment(Environment $environment):self
    {
        $channels=self::defaults()->channels;
        foreach(['TELEGRAM'=>'Telegram','MAX'=>'MAX','VK'=>'ВКонтакте'] as $key=>$label){
            $url=$environment->get('CONTACT_'.$key.'_URL');
            if($url==='')continue;
            if (!self::validMessenger($label, $url)) continue;
            $channels[]=['label'=>$label,'href'=>$url];
        }
        return new self($channels);
    }
    public static function validMessenger(string $label, string $url): bool
    {
        if (!self::https($url) || str_contains($url, '\\')) return false;
        $parts = parse_url($url);
        $host = strtolower($parts['host']);
        if ($label === 'ВКонтакте') return true;
        if (($parts['port'] ?? 443) !== 443 || trim($parts['path'] ?? '', '/') === '') return false;
        return match ($label) {
            'Telegram' => $host === 't.me',
            'MAX' => $host === 'max.ru',
            default => false,
        };
    }

    private static function https(string $url):bool
    {
        $parts=parse_url($url);
        return filter_var($url,FILTER_VALIDATE_URL)!==false && ($parts['scheme']??'')==='https' && isset($parts['host']) && !isset($parts['user']) && !isset($parts['pass']) && !preg_match('/[\x00-\x20\x7f]/',$url);
    }
}
