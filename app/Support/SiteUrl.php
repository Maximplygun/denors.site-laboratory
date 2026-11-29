<?php
declare(strict_types=1);
namespace Denors\Support;

use Denors\Catalog\OriginalPath;
use InvalidArgumentException;

final readonly class SiteUrl
{
    public string $origin;

    public function __construct(string $origin='https://denors.site-laboratory.ru')
    {
        $parts=parse_url($origin);
        if(!filter_var($origin,FILTER_VALIDATE_URL) || !$parts || !isset($parts['host'])
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])
            || !in_array($parts['path']??'',['','/'],true)
            || (($parts['scheme']??'')!=='https' && !(($parts['scheme']??'')==='http' && in_array($parts['host'],['localhost','127.0.0.1','[::1]'],true)))) {
            throw new InvalidArgumentException('APP_URL must be an HTTPS origin (HTTP allowed for localhost only).');
        }
        $this->origin=rtrim($origin,'/');
    }

    public function absolute(string $path): string
    {
        OriginalPath::validate($path);
        return $this->origin.$path;
    }
}
