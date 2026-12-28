<?php
declare(strict_types=1);
namespace Denors\Catalog;

final class ProductPreview
{
    private const PUBLIC_ROOT=__DIR__.'/../../public';

    private static function target(string $path): ?string
    {
        $file=self::PUBLIC_ROOT.$path;
        if (!is_file($file) || filesize($file)<24576) return null;
        return '/uploads/product-previews/'.hash('sha256','640-v1:'.$path.':'.filesize($file).':'.filemtime($file)).'.webp';
    }

    public static function url(string $path): ?string
    {
        $target=self::target($path);
        return $target && is_file(self::PUBLIC_ROOT.$target) ? $target : null;
    }

    public static function generate(string $path):bool
    {
        $target=self::target($path);
        if (!$target || is_file(self::PUBLIC_ROOT.$target)) return false;
        $file=self::PUBLIC_ROOT.$path;
        $size=@getimagesize($file);
        if (!$size || $size[0]*$size[1]>12000000 || !in_array($size[2],[IMAGETYPE_PNG,IMAGETYPE_JPEG,IMAGETYPE_WEBP],true)) return false;
        $input=@imagecreatefromstring(file_get_contents($file));
        if (!$input) return false;
        $scale=min(1,640/max($size[0],$size[1]));
        $width=max(1,(int)round($size[0]*$scale));
        $height=max(1,(int)round($size[1]*$scale));
        $out=imagecreatetruecolor($width,$height);
        imagealphablending($out,false);
        imagesavealpha($out,true);
        imagecopyresampled($out,$input,0,0,0,0,$width,$height,$size[0],$size[1]);
        $dir=dirname(self::PUBLIC_ROOT.$target);
        if (!is_dir($dir) && !mkdir($dir,0755,true) && !is_dir($dir)) throw new \RuntimeException('Preview directory unavailable.');
        $tmp=tempnam($dir,'preview-');
        try {
            if (!imagewebp($out,$tmp,86) || !filesize($tmp) || filesize($tmp)>=filesize($file)) return false;
            chmod($tmp,0644);
            return rename($tmp,self::PUBLIC_ROOT.$target);
        } finally {
            if (is_file($tmp)) unlink($tmp);
        }
    }
}
