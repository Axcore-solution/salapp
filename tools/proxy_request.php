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
$files = [];
$content = null;
if ($raw !== '' && stripos($ct, 'application/x-www-form-urlencoded') !== false) {
    parse_str($raw, $params);
} elseif ($raw !== '' && preg_match('/multipart\/form-data;\s*boundary=(.+)$/i', $ct, $bm)) {
    // Minimal multipart parser: text fields (bracket names work) and file uploads.
    $query = [];
    foreach (explode('--'.trim($bm[1], '"'), $raw) as $part) {
        $part = ltrim($part, "\r\n");
        if ($part === '' || str_starts_with($part, '--')) {
            continue;
        }
        [$head, $value] = array_pad(explode("\r\n\r\n", $part, 2), 2, '');
        $value = preg_replace('/\r\n$/', '', $value);
        if (! preg_match('/name="([^"]*)"/', $head, $nm)) {
            continue;
        }
        if (preg_match('/filename="([^"]*)"/', $head, $fm)) {
            if ($fm[1] !== '' && $value !== '') {
                $tmp = tempnam(sys_get_temp_dir(), 'up');
                file_put_contents($tmp, $value);
                $mime = preg_match('/Content-Type:\s*([^\r\n]+)/i', $head, $mm) ? trim($mm[1]) : 'application/octet-stream';
                $files[$nm[1]] = new \Illuminate\Http\UploadedFile($tmp, $fm[1], $mime, null, true);
            }
        } else {
            $query[] = urlencode($nm[1]).'='.urlencode($value);
        }
    }
    parse_str(implode('&', $query), $params);
    $ct = '';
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

$request = Request::create($in['uri'] ?? 'http://salapp.local/', $method, $params, $in["cookies"] ?? [], $files, $server, $content);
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
