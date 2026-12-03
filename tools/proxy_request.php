<?php

/**
 * Dev tool: runs ONE HTTP request through the real Laravel kernel and prints the response as JSON.
 * Used where a listening socket is not allowed (shared hosting) so a browser test runner can still drive the app:
 *
 *   echo '{"method":"GET","uri":"http://salapp.local/","cookies":{},"headers":{}}' | php tools/proxy_request.php
 *
 * Input JSON: method, uri, headers{}, cookies{}, body (base64), content_type. Output JSON: status, headers{}, cookies[], body (base64).
 */

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';

$in = json_decode((string) stream_get_contents(STDIN), true) ?: [];
$method = strtoupper($in['method'] ?? 'GET');
$ct = $in['content_type'] ?? ($in['headers']['content-type'] ?? '');
$raw = isset($in['body']) ? base64_decode($in['body']) : '';
$params = [];
$content = null;
if ($raw !== '' && stripos($ct, 'application/x-www-form-urlencoded') !== false) {
    parse_str($raw, $params);
} elseif ($raw !== '') {
    $content = $raw;
}

$server = ['HTTP_ACCEPT' => $in['headers']['accept'] ?? 'text/html', 'REMOTE_ADDR' => '127.0.0.1'];
if ($ct) {
    $server['CONTENT_TYPE'] = $ct;
}
foreach (($in['headers'] ?? []) as $k => $v) {
    $k = strtolower($k);
    if (in_array($k, ['x-requested-with', 'x-csrf-token', 'accept-language', 'referer', 'origin', 'user-agent', 'x-xsrf-token'], true)) {
        $server['HTTP_'.strtoupper(str_replace('-', '_', $k))] = $v;
    }
}

$request = Request::create($in['uri'] ?? 'http://salapp.local/', $method, $params, $in['cookies'] ?? [], [], $server, $content);
$kernel = $app->make(Kernel::class);
$response = $kernel->handle($request);

ob_start();
$response->sendContent();
$body = (string) ob_get_clean();

$headers = [];
foreach ($response->headers->allPreserveCaseWithoutCookies() as $k => $vals) {
    $headers[$k] = $vals;
}
$cookies = array_map(fn ($c) => (string) $c, $response->headers->getCookies());
echo json_encode(['status' => $response->getStatusCode(), 'headers' => $headers, 'cookies' => $cookies, 'body' => base64_encode($body)]);
$kernel->terminate($request, $response);
