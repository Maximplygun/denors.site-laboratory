<?php
declare(strict_types=1);
namespace Denors\Import;

use RuntimeException;

final class CategoryCsv
{
    public static function originalPath(string $url): string
    {
        $parts=parse_url($url);$path=$parts['path']??'';
        if(!$parts || ($parts['scheme']??'')!=='https' || ($parts['host']??'')!=='denors.ru' || isset($parts['user']) || isset($parts['pass']) || isset($parts['port']) || isset($parts['query']) || isset($parts['fragment']))throw new RuntimeException('Invalid category permalink.');
        \Denors\Catalog\OriginalPath::validate($path);
        if(in_array($path,['/','/shop/'],true) || preg_match('~\A/(?:product|assets|wp-content|storage|app|bootstrap|config|scripts|tests)(?:/|$)|(?:^|/)\.{1,2}(?:/|$)|[\x00-\x20\\\\]~',rawurldecode($path)))throw new RuntimeException('Reserved/unsafe category path.');
        return $path;
    }
    public static function seoText(string $value, string $name): string
    {
        return ProductCsv::seoText(str_replace(['%%term_title%%','%%page%%'], [$name,''], $value), $name);
    }

    public function read(string $file): array
    {
        $stream=fopen($file,'rb');
        if(!$stream)throw new RuntimeException('Category CSV unreadable.');
        $rows=[];$extras=[];$sourceRows=[];
        try {
            $header=fgetcsv($stream,separator:';',escape:'');
            if(!$header)throw new RuntimeException('Empty category CSV.');
            $header[0]=ltrim($header[0],"\xef\xbb\xbf");
            $legacyHeader=['Term ID','Term Name','Term Slug','Image URL','Parent ID','Parent Name','SEO TITLE','SEO DESCRIPTION'];
            $extended=$header===['Term ID','Term Name','Term Slug','Image URL','Parent ID','Description','Parent Name','SEO TITLE','SEO DESCRIPTION','Custom URI','Parent Slug','Term Permalink','Term Slug'];
            if(!$extended && $header!==$legacyHeader)throw new RuntimeException('Unexpected category CSV header.');
            $paths=[];
            while(($row=fgetcsv($stream,separator:';',escape:''))!==false){
                if(!array_filter($row,static fn($v)=>trim((string)$v)!==''))continue;
                if(count($row)!==count($header))throw new RuntimeException('Invalid category CSV width.');
                foreach($row as $value)if(!mb_check_encoding($value,'UTF-8'))throw new RuntimeException('Invalid category UTF-8.');
                $raw=$row;
                if($extended){
                    $path=self::originalPath($raw[11]);
                    if($raw[2]!==$raw[12] || trim($raw[9],'/')!==trim($path,'/') || isset($paths[$path]))throw new RuntimeException('Duplicate/inconsistent category permalink.');
                    $paths[$path]=true;
                    $extras[(int)$raw[0]]=['original_url'=>$raw[11],'original_path'=>$path,'description_text'=>ProductCsv::plainText($raw[5]),'parent_slug'=>$raw[10]];
                    $row=[$raw[0],$raw[1],$raw[2],$raw[3],$raw[4],$raw[6],$raw[7],$raw[8]];
                }
                if(!ctype_digit($row[0]) || (int)$row[0]<=0 || isset($rows[(int)$row[0]]) || !ctype_digit($row[4]) || trim($row[1])==='' || !preg_match('/\A[\p{L}\p{N}_%.-]+\z/u',$row[2]))throw new RuntimeException('Invalid/duplicate category identity.');
                if($row[3]!=='' && !ProductCsv::imageUrl($row[3]))throw new RuntimeException('Unsafe category image URL.');
                $rows[(int)$row[0]]=$row;
                $sourceRows[(int)$row[0]]=array_combine($header,$raw);
            }
        } finally { fclose($stream); }
        $categories=[];$resolved=[];$visiting=[];$images=[];
        $resolve=function(int $id)use(&$resolve,&$categories,&$resolved,&$visiting,&$images,$rows,$sourceRows,$extras):array{
            if(isset($resolved[$id]))return $resolved[$id];
            if(isset($visiting[$id]))throw new RuntimeException('Category parent cycle.');
            if(!isset($rows[$id]))throw new RuntimeException('Missing category parent.');
            $visiting[$id]=true;$r=$rows[$id];$parent=null;$chain=[];
            if((int)$r[4]!==0){$parent=$resolve((int)$r[4]);if($parent['name']!==$r[5])throw new RuntimeException('Category parent name differs.');$chain=$parent['chain'];}
            elseif($r[5]!=='')throw new RuntimeException('Unexpected root parent name.');
            $chain[]=$r[1];$key=hash('sha256',json_encode($chain,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));
            if(isset($categories[$key]))throw new RuntimeException('Duplicate category chain.');
            $category=['key'=>$key,'source_term_id'=>$id,'name'=>$r[1],'slug'=>$r[2],'parent_key'=>$parent['key']??null,'chain'=>$chain,
                'seo_title'=>trim($r[6])!==''?self::seoText($r[6],$r[1]):null,'seo_description'=>trim($r[7])!==''?self::seoText($r[7],$r[1]):null,
                'image_url'=>$r[3]!==''?$r[3]:null,'source_payload'=>$sourceRows[$id]];
            if(isset($extras[$id])){
                if(($parent['slug']??'')!==$extras[$id]['parent_slug'])throw new RuntimeException('Category parent slug differs.');
                $category+=$extras[$id];
            }
            if($r[3]!=='')$images[hash('sha256',$r[3])]=$r[3];
            $categories[$key]=$category;$resolved[$id]=$category;unset($visiting[$id]);return $category;
        };
        foreach(array_keys($rows) as $id)$resolve($id);
        return ['version'=>$extended?2:1,'source_sha256'=>hash_file('sha256',$file),'categories'=>array_values($categories),'images'=>$images];
    }
}
