<?php

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$public = realpath(__DIR__ . '/../../public');
$file = realpath($public . $path);
if ($file && str_starts_with($file, $public . DIRECTORY_SEPARATOR) && is_file($file)
    && preg_match('/\.(css|js|svg|ico|png|jpe?g|webp|woff2?)$/i', $file)
    && !str_starts_with(str_replace('\\', '/', $path), '/uploads/')) {
    $mime = ['css' => 'text/css', 'js' => 'text/javascript', 'svg' => 'image/svg+xml', 'ico' => 'image/x-icon'];
    header('Content-Type: ' . ($mime[pathinfo($file, PATHINFO_EXTENSION)] ?? mime_content_type($file)));
    readfile($file);
    return;
}
$app = require __DIR__ . '/bootstrap.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$request = Illuminate\Http\Request::capture();
$response = $kernel->handle($request);
$response->send();
$kernel->terminate($request, $response);
