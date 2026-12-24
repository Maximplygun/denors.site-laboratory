<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap/autoload.php';
use Denors\Content\{ContentBlocks,ContentRegistry,ContentValidator,BlogCatalog};
$root=dirname(__DIR__);$checks=0;$check=static function(bool $ok,string $label)use(&$checks){if(!$ok)throw new RuntimeException('FAIL: '.$label);++$checks;};
$blocks=ContentBlocks::parse("## Раздел\r\n\r\nАбзац <script>example</script>\r\nпродолжение\r\n\r\n- Первый\r\n- Второй\r\n\r\n3. Третий\r\n4. Четвёртый");
$check(array_column($blocks,'type')===['heading','paragraph','ul','ol'],'plain text block structure');
$check($blocks[3]['start']===3,'numbered list start preserved');
$check(ContentBlocks::parse(ContentBlocks::encode($blocks))===$blocks,'block roundtrip and line ending normalization');
$source=new BlogCatalog($root.'/resources/content/blog.json');$post=array_values($source->posts)[0];
$check(ContentBlocks::parse(ContentBlocks::encode($post['blocks']))===$post['blocks'],'all imported article blocks and numbering roundtrip exactly');
$defs=ContentRegistry::definitions();$check(count(array_unique(array_column($defs,'key')))===count($defs),'distinct known content keys');
$check(count(array_filter($defs,static fn($d)=>$d['kind']==='page'))===10,'four information pages and six service pages');
$check(ContentRegistry::definition('page',str_repeat('f',64))===null,'unknown page not approved');
$check(ContentValidator::fields('page',['title'=>'','h1'=>'','body_text'=>''],false)['body_text']==='','empty draft supported');
foreach([
    ['page',['title'=>'Название','h1'=>'H1','body_text'=>''],true],
    ['hero',['title'=>'Текст','lead'=>'Описание','primary_label'=>'Кнопка','secondary_label'=>'Кнопка','primary_target'=>'javascript:alert(1)','secondary_target'=>'contact'],true],
    ['service',['title'=>'Услуга','body_text'=>'Описание','position'=>'0'],true],
    ['review',['title'=>'Отзыв','body_text'=>'Текст','author'=>'Автор','source_note'=>'Источник','confirmed'=>'1','position'=>'-1'],true],
    ['post',['title'=>[],'h1'=>'H1','body_text'=>'Текст'],true],
    ['page',['title'=>'Текст','h1'=>'H1','body_text'=>'##'],true],
] as [$kind,$fields,$publish]){$failed=false;try{ContentValidator::fields($kind,$fields,$publish);}catch(InvalidArgumentException){$failed=true;}$check($failed,'invalid publication rejected '.$kind);}
$confirmed=ContentValidator::fields('service',['title'=>'Подтверждено','body_text'=>'Описание','source_note'=>'Документ','confirmed'=>'1','position'=>'0','url'=>'/invented/'],true);
$check($confirmed['confirmed']&&!array_key_exists('url',$confirmed),'no arbitrary public URL accepted');
$view=new \Denors\Support\View($root.'/resources/views');$html=$view->render('components/content-blocks',['contentBlocks'=>$blocks]);
$check(str_contains($html,'&lt;script&gt;example&lt;/script&gt;')&&!str_contains($html,'<script>example</script>'),'all body text escaped');
echo "PASS: $checks content registry/blocks/validation/escaping checks.\n";
