<?php
declare(strict_types=1);
namespace Denors\Content;

/** A small plain-text editor format; never HTML/Markdown execution. */
final class ContentBlocks
{
    public static function parse(string $text):array
    {
        $blocks=[];$paragraph=[];$list=null;
        $flushParagraph=static function()use(&$blocks,&$paragraph){if($paragraph){$blocks[]=['type'=>'paragraph','text'=>implode("\n",$paragraph)];$paragraph=[];}};
        $flushList=static function()use(&$blocks,&$list){if($list!==null){$blocks[]=$list;$list=null;}};
        foreach(explode("\n",str_replace(["\r\n","\r"],"\n",trim($text))) as $line){
            $line=trim($line);if($line===''){$flushParagraph();$flushList();continue;}
            if($line==='##')throw new \InvalidArgumentException('Пустой заголовок раздела.');
            if(str_starts_with($line,'## ')){$flushParagraph();$flushList();$heading=trim(substr($line,3));if($heading==='')throw new \InvalidArgumentException('Пустой заголовок раздела.');$blocks[]=['type'=>'heading','text'=>$heading];}
            elseif(preg_match('/\A(- |([1-9][0-9]{0,3})\. )(.+)\z/u',$line,$m)){
                $flushParagraph();$type=$m[2]===''?'ul':'ol';$start=$type==='ol'?(int)$m[2]:null;
                if($list!==null&&($list['type']!==$type||($type==='ol'&&$start!==($list['start']+count($list['items'])))))$flushList();
                if($list===null){if($start!==null&&$start>1000)throw new \InvalidArgumentException('Начальный номер списка — до 1000.');$list=['type'=>$type,'items'=>[]];if($type==='ol')$list['start']=$start;}$list['items'][]=$m[3];
            }else{$flushList();$paragraph[]=$line;}
        }
        $flushParagraph();$flushList();if(count($blocks)>200)throw new \InvalidArgumentException('Не более 200 текстовых блоков.');return $blocks;
    }
    public static function encode(array $blocks):string
    {
        $parts=[];foreach($blocks as $b){
            if($b['type']==='heading')$parts[]='## '.$b['text'];
            elseif($b['type']==='paragraph')$parts[]=$b['text'];
            else{$items=[];foreach($b['items'] as $i=>$item)$items[]=($b['type']==='ul'?'- ':((int)($b['start']??1)+$i).'. ').$item;$parts[]=implode("\n",$items);}
        }return implode("\n\n",$parts);
    }
    public static function sections(array $blocks):array
    {
        $sections=[];$current=null;
        foreach($blocks as $block){
            if($block['type']==='heading'){if($current!==null)$sections[]=$current;$current=['heading'=>$block['text'],'paragraphs'=>[],'bullets'=>[]];}
            else{
                $current??=['heading'=>'Подробности','paragraphs'=>[],'bullets'=>[]];
                if($block['type']==='paragraph')$current['paragraphs'][]=$block['text'];
                else foreach($block['items'] as $i=>$item)$current['bullets'][]=($block['type']==='ol'?((int)($block['start']??1)+$i).'. ':'').$item;
            }
        }
        if($current!==null)$sections[]=$current;return $sections;
    }
    public static function fromSections(array $sections):array
    {
        $blocks=[];foreach($sections as $s){$blocks[]=['type'=>'heading','text'=>$s['heading']];foreach($s['paragraphs']??[] as $p)$blocks[]=['type'=>'paragraph','text'=>$p];if($s['bullets']??[])$blocks[]=['type'=>'ul','items'=>$s['bullets']];}return $blocks;
    }
}
