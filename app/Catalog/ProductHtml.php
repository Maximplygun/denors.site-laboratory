<?php
declare(strict_types=1);
namespace Denors\Catalog;

final class ProductHtml
{
    public static function clean(string $html): string
    {
        if (trim($html)==='') return '';
        $doc=new \DOMDocument();
        $doc->loadHTML('<!doctype html><html><head><meta charset="utf-8"></head><body>'.$html.'</body></html>',
            LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING);
        return self::children($doc->getElementsByTagName('body')->item(0));
    }

    private static function children(\DOMNode $parent): string
    {
        $out='';
        foreach ($parent->childNodes as $node) {
            if ($node instanceof \DOMText) {
                $out.=htmlspecialchars($node->nodeValue,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
                continue;
            }
            if (!$node instanceof \DOMElement) continue;
            $tag=strtolower($node->tagName);
            if (in_array($tag,['script','style','iframe','svg','object','embed','math','template','form'],true)) continue;
            if ($tag==='br') { $out.='<br>'; continue; }
            $inner=self::children($node);
            $tag=['div'=>'p','b'=>'strong','i'=>'em','h1'=>'h2'][$tag]??$tag;
            $attrs='';
            if ($tag==='a') {
                $href=trim($node->getAttribute('href'));
                if (!preg_match('~\A(?:/(?!/)|#[\w-]|https?://[^/])~i',$href) || preg_match('~[\x00-\x20\\\\]~',$href)) {
                    $out.=$inner;
                    continue;
                }
                $attrs=' href="'.htmlspecialchars($href,ENT_QUOTES,'UTF-8').'"';
                if ($node->getAttribute('target')==='_blank') $attrs.=' target="_blank" rel="noopener noreferrer"';
            } elseif (!in_array($tag,['p','h2','h3','h4','strong','em','u','s','ol','ul','li','table','thead','tbody','tr','th','td','blockquote'],true)) {
                $out.=$inner;
                continue;
            }
            $out.='<'.$tag.$attrs.'>'.$inner.'</'.$tag.'>';
        }
        return $out;
    }

    public static function text(string $html): string
    {
        return trim(html_entity_decode(strip_tags(preg_replace('~<br>|</(?:p|li|tr|h[234]|blockquote)>~',"\n",$html)),ENT_QUOTES|ENT_HTML5,'UTF-8'));
    }
}
