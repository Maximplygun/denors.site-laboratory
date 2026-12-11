<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap/autoload.php';

use Denors\Application;
use Denors\Content\BlogCatalog;
use Denors\Support\{SiteUrl, View};
use Denors\Controllers\BlogController;

$root = dirname(__DIR__); $checks = 0;
$check = static function(bool $ok, string $label) use (&$checks): void {
    if (!$ok) throw new RuntimeException('FAIL: '.$label);
    ++$checks;
};
$catalog = new BlogCatalog($root.'/resources/content/blog.json');
$check(count($catalog->posts)===1 && count($catalog->categories)===1, 'only supplied article/category published');
$post = array_values($catalog->posts)[0];
$check(array_column(array_filter($post['blocks'],static fn(array $block):bool=>$block['type']==='ol'),'start')===[1,1,2,3,4,1,1], 'source list numbering retained');
$check(count($post['blocks'])===27 && $post['published_at']==='2026-04-06T17:48:35+00:00', 'source body and date preserved');
$check(is_file($root.'/public'.$post['image']) && getimagesize($root.'/public'.$post['image'])[0]===1024, 'local source image available');
$redirects = require $root.'/config/blog-redirects.php';
$check(count($redirects)===29, '29 exact dispositions');
foreach (['https://denors.site-laboratory.ru','https://denors.ru'] as $origin) {
    $app = new Application($root.'/resources/views', baseUrl:$origin);
    foreach ($catalog->paths() as $path) {
        $response = $app->handle('GET',$path);
        $check($response->status===200 && !isset($response->headers['Location']), 'direct blog route 200');
        $doc=new DOMDocument(); @$doc->loadHTML('<?xml encoding="UTF-8">'.$response->body); $x=new DOMXPath($doc);
        $check($x->query('//h1')->length===1 && $x->query('//link[@rel="canonical"]')->length===1, 'one H1/canonical');
        $check($x->query('//link[@rel="canonical"]')->item(0)->getAttribute('href')===$origin.$path, 'canonical origin and exact path');
        $check($app->handle('HEAD',$path)->status===200 && $app->handle('POST',$path)->status===405, 'HEAD/POST contract');
        $check(str_contains($response->headers['X-Robots-Tag'],'noindex'), 'staging noindex');
        $breadcrumbs=[];
        foreach ($x->query('//script[@type="application/ld+json"]') as $script) {
            $schema=json_decode($script->textContent,true,flags:JSON_THROW_ON_ERROR);
            if (($schema['@type']??'')==='BreadcrumbList') $breadcrumbs[]=$schema;
        }
        $check(count($breadcrumbs)===1, 'one BreadcrumbList per blog page');
        $items=$breadcrumbs[0]['itemListElement'];
        $expectedCount=$path==='/blog/'?2:($path===$post['path']?4:3);
        $check(count($items)===$expectedCount && array_column($items,'position')===range(1,$expectedCount), 'breadcrumb hierarchy and positions');
        $check($items[0]['item']===$origin && $items[1]['item']===$origin.'/blog/' && $items[$expectedCount-1]['item']===$origin.$path, 'breadcrumb origins and current URL');
        if ($origin==='https://denors.ru') $check(!str_contains($response->body,'denors.site-laboratory.ru'), 'technical host absent');
        if ($path===$post['path']) {
            $check($x->query('//h1')->item(0)->textContent===$post['h1'], 'original H1');
            $check($x->query('//title')->item(0)->textContent===$post['title'], 'original SEO title');
            $check($x->query('//meta[@name="description"]')->item(0)->getAttribute('content')===$post['description'], 'original description');
            $json=json_decode($x->query('//script[@type="application/ld+json"]')->item(0)->textContent,true,flags:JSON_THROW_ON_ERROR);
            $check($json['url']===$origin.$path && $json['datePublished']===$post['published_at'], 'structured data uses source values');
            foreach ($post['blocks'] as $block) foreach ($block['items']??[$block['text']] as $text) $check(str_contains($response->body,htmlspecialchars($text,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8')), 'source block text retained');
        }
    }
    foreach ($redirects as $source=>$target) {
        $response=$app->handle('GET',$source);
        $check($response->status===301 && ($response->headers['Location']??'')===$target, 'exact 301 target');
        $check(!isset($redirects[$target]) && $app->handle('GET',$target)->status===200, 'one-hop live target');
        $check(($app->handle('HEAD',$source)->headers['Location']??'')===$target && $app->handle('POST',$source)->status===405, 'redirect method contract');
        $check(($app->handle('GET',$source.'?utm_source=a')->headers['Location']??'')===$target.'?utm_source=a', 'query preserved');
    }
    foreach (['/blog/missing/','/blog/?page=2','/blog/?page[]=2','/blog/?page=0','/product-tag/not-in-approved-list/','/privacy-policy/','/delivery/'] as $path) $check($app->handle('GET',$path)->status===404, 'no invented route or catch-all redirect');
}
// Test pagination and escaping on isolated fixtures, never registered publicly.
$temp=tempnam(sys_get_temp_dir(),'denors-blog-');
try {
    $data=json_decode(file_get_contents($root.'/resources/content/blog.json'),true,flags:JSON_THROW_ON_ERROR);
    $data['posts']=[];
    for ($i=1;$i<=13;$i++) {$item=$post;$item['slug']='fixture-'.$i;$item['path']='/blog/'.$item['category_slug'].'/'.$item['slug'].'/';$item['h1']='</script><img src=x onerror=alert(1)> '.$i;$data['posts'][]=$item;}
    file_put_contents($temp,json_encode($data,JSON_THROW_ON_ERROR));
    $controller=new BlogController(new View($root.'/resources/views'),new SiteUrl('https://denors.ru'),new BlogCatalog($temp));
    $first=$controller->listing(null,'/blog/');$second=$controller->listing(null,'/blog/?page=2');
    $check(substr_count($first->body,'class="blog__card stack"')===12 && substr_count($second->body,'class="blog__card stack"')===1, '12-per-page split');
    $check(str_contains($second->body,'href="/blog/"') && !str_contains($second->body,'?page=1'), 'clean first-page link');
    $check(str_contains($second->body,'rel="canonical" href="https://denors.ru/blog/?page=2"'), 'page 2 canonical');
    $check(str_contains($first->body,'&lt;img') && !str_contains($first->body,'<img src=x'), 'text XSS escaped');
    $check($controller->listing(null,'/blog/?page=3')->status===404, 'out of range is 404');
    $unsafeArticle=$controller->article($data['posts'][0]['path']);
    $check(!str_contains($unsafeArticle->body,'</script><img src=x'), 'JSON-LD cannot break out of script');
    $unsafeDoc=new DOMDocument(); @$unsafeDoc->loadHTML('<?xml encoding="UTF-8">'.$unsafeArticle->body);
    $schemas=[];
    foreach ((new DOMXPath($unsafeDoc))->query('//script[@type="application/ld+json"]') as $node) $schemas[]=json_decode($node->textContent,true,flags:JSON_THROW_ON_ERROR);
    $check(count($schemas)===2 && $schemas[1]['itemListElement'][3]['name']===$data['posts'][0]['h1'], 'escaped breadcrumb title round trips through JSON');
    // Validate the same HTTP response checker with known-good and broken HTML.
    $stagingOrigin='https://denors.site-laboratory.ru';
    $stagingApp=new Application($root.'/resources/views',baseUrl:$stagingOrigin);
    $validate=static function(string $html,string $path) use ($temp,$root,$stagingOrigin):array {
        file_put_contents($temp,$html);
        $process=proc_open([PHP_BINARY,__DIR__.'/check-blog-response.php',$temp,$stagingOrigin,$path], [1=>['pipe','w'],2=>['pipe','w']],$pipes,$root);
        if (!is_resource($process)) throw new RuntimeException('Unable to run HTTP response validator.');
        $stdout=stream_get_contents($pipes[1]);$stderr=stream_get_contents($pipes[2]);
        fclose($pipes[1]);fclose($pipes[2]);
        return [proc_close($process),$stdout.$stderr];
    };
    foreach ($catalog->paths() as $path) {
        [$status,$message]=$validate($stagingApp->handle('GET',$path)->body,$path);
        $check($status===0 && str_contains($message,'PASS:'), 'HTTP validator accepts current blog HTML');
    }
    $validIndex=$stagingApp->handle('GET','/blog/')->body;
    $missingBreadcrumb=preg_replace('~<script type="application/ld\+json">.*?</script>~s','',$validIndex);
    [$status,$message]=$validate($missingBreadcrumb,'/blog/');
    $check($status!==0 && str_contains($message,'BreadcrumbList'), 'HTTP validator rejects missing schema');
    [$status,$message]=$validate(str_replace('rel="canonical" href="'.$stagingOrigin,'rel="canonical" href="https://wrong.example',$validIndex),'/blog/');
    $check($status!==0 && str_contains($message,'canonical'), 'HTTP validator rejects wrong canonical origin');
    $validArticle=$stagingApp->handle('GET',$post['path'])->body;
    [$status,$message]=$validate(str_replace('"item":"'.$stagingOrigin.$catalog->categories[$post['category_slug']]['path'].'"','"item":"'.$stagingOrigin.'/blog/wrong/"',$validArticle),$post['path']);
    $check($status!==0 && str_contains($message,'category'), 'HTTP validator rejects wrong breadcrumb category');
    [$status,$message]=$validate(str_replace('"datePublished":"'.$post['published_at'].'"','"datePublished":"2000-01-01"',$validArticle),$post['path']);
    $check($status!==0 && str_contains($message,'publication date'), 'HTTP validator rejects stale article metadata');
} finally { unlink($temp); }
echo "PASS: $checks blog/content/redirect/SEO/pagination checks.\n";
