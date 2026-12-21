<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') exit(1);
$client = curl_init();
curl_setopt_array($client, [
    CURLOPT_HEADER => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_FOLLOWLOCATION => false,
    CURLOPT_TIMEOUT => 20,
]);
foreach (['/cart/', '/checkout/', '/estimate/?view=modal', '/admin/login/'] as $path) {
    curl_setopt($client, CURLOPT_URL, 'https://denors.site-laboratory.ru'.$path);
    $response = curl_exec($client);
    if ($response === false || curl_getinfo($client, CURLINFO_RESPONSE_CODE) !== 200) {
        throw new RuntimeException("Unexpected response for $path");
    }
    $headers = substr($response, 0, curl_getinfo($client, CURLINFO_HEADER_SIZE));
    foreach (['Cache-Control: no-store', 'X-Frame-Options: DENY', 'Referrer-Policy: same-origin',
              "form-action 'self'", "frame-ancestors 'none'", "base-uri 'none'"] as $rule) {
        if (stripos($headers, $rule) === false) throw new RuntimeException("Missing $rule on $path");
    }
    $admin = $path === '/admin/login/';
    $name = $admin ? 'DENORSADMIN' : 'DENORSSESSID';
    if (!preg_match("/^Set-Cookie: $name=[^;]+;([^\r\n]+)/mi", $headers, $cookie)) {
        throw new RuntimeException("Missing session cookie on $path");
    }
    $attributes = array_map('trim', explode(';', strtolower($cookie[1])));
    foreach (['secure', 'httponly', $admin ? 'samesite=strict' : 'samesite=lax', $admin ? 'path=/admin/' : 'path=/'] as $attribute) {
        if (!in_array($attribute, $attributes, true)) throw new RuntimeException("Missing $attribute on $path");
    }
    echo "PASS: $path headers and session cookie\n";
}
