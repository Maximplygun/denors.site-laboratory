<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit(1);
require dirname(__DIR__,2) . '/bootstrap/autoload.php';
$root = dirname(__DIR__,2);
$package = json_decode(file_get_contents($argv[1] ?? $root . '/storage/import/products.json'), true, flags: JSON_THROW_ON_ERROR);
$output = $root . '/storage/import/images.json';
$manifest = is_file($output) ? json_decode(file_get_contents($output), true, flags: JSON_THROW_ON_ERROR) : [];
$pending = [];
foreach ($package['images'] as $key => $url) {
    if (!\Denors\Import\ProductCsv::imageUrl($url)) throw new RuntimeException('Image host/path rejected.');
    $relative = rawurldecode(parse_url($url, PHP_URL_PATH));
    $target = $root . '/public' . $relative;
    if (($manifest[$key]['status'] ?? '') === 'ok' && is_file($target) && hash_file('sha256',$target) === $manifest[$key]['sha256']) continue;
    $pending[$key] = ['url' => $url, 'relative' => $relative, 'target' => $target];
}
foreach (array_chunk($pending, 6, true) as $batch) {
    $multi = curl_multi_init(); $handles = []; $buffers = [];
    foreach ($batch as $key => $item) {
        $buffers[$key] = '';
        $handle = curl_init($item['url']);
        curl_setopt_array($handle, [CURLOPT_FOLLOWLOCATION => false, CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_TIMEOUT => 40,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS, CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_USERAGENT => 'Denors-Owner-MediaImport/1.0', CURLOPT_WRITEFUNCTION => static function ($ch, string $chunk) use (&$buffers,$key): int {
                if (strlen($buffers[$key]) + strlen($chunk) > 20 * 1024 * 1024) return 0;
                $buffers[$key] .= $chunk; return strlen($chunk);
            }]);
        curl_multi_add_handle($multi,$handle); $handles[$key] = $handle;
    }
    do { curl_multi_exec($multi,$running); if ($running) curl_multi_select($multi,1.0); } while ($running);
    $errors = [];
    while ($message = curl_multi_info_read($multi)) $errors[spl_object_id($message['handle'])] = $message['result'];
    foreach ($handles as $key => $handle) {
        $item = $batch[$key]; $status = curl_getinfo($handle,CURLINFO_RESPONSE_CODE);
        $info = @getimagesizefromstring($buffers[$key]);
        if ($status === 200 && ($errors[spl_object_id($handle)] ?? CURLE_FAILED_INIT) === CURLE_OK && $info && in_array($info['mime'], ['image/jpeg','image/png','image/gif','image/webp','image/avif'],true) && $info[0] * $info[1] <= 100000000) {
            if (!is_dir(dirname($item['target']))) mkdir(dirname($item['target']),0700,true);
            $hash = hash('sha256',$buffers[$key]);
            if (is_file($item['target']) && hash_file('sha256',$item['target']) !== $hash) {
                $manifest[$key] = ['url'=>$item['url'],'status'=>'conflict','http'=>$status];
            } else {
                file_put_contents($item['target'] . '.part',$buffers[$key],LOCK_EX); rename($item['target'] . '.part',$item['target']);
                $manifest[$key] = ['url'=>$item['url'],'status'=>'ok','path'=>$item['relative'],'sha256'=>$hash,'mime'=>$info['mime'],'width'=>$info[0],'height'=>$info[1]];
            }
        } else $manifest[$key] = ['url'=>$item['url'],'status'=>'failed','http'=>$status,'curl_error'=>$errors[spl_object_id($handle)] ?? CURLE_FAILED_INIT];
        curl_multi_remove_handle($multi,$handle); curl_close($handle);
    }
    curl_multi_close($multi);
    file_put_contents($output . '.tmp',json_encode($manifest,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR)); rename($output . '.tmp',$output);
    echo 'Successful images: ', count(array_filter(array_intersect_key($manifest,$package['images']), static fn ($image) => $image['status'] === 'ok')), '/', count($package['images']), "\n";
}
$counts = array_count_values(array_column(array_intersect_key($manifest,$package['images']),'status'));
echo json_encode($counts), "\n";
exit(isset($counts['failed']) || isset($counts['conflict']) ? 2 : 0);
