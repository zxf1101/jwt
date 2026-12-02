<?php
declare(strict_types=1);

use Lcobucci\JWT\Health\Probe;

$requestUri = $_SERVER['REQUEST_URI'] ?? '';
$path       = parse_url($requestUri, PHP_URL_PATH);

if (! is_string($path) || (substr($path, -7) !== '/health' && $path !== '/health.php')) {
    http_response_code(404);
    return;
}

$autoloaders = [
    __DIR__ . '/vendor/autoload.php',
    dirname(__DIR__, 2) . '/autoload.php',
];

foreach ($autoloaders as $autoloader) {
    if (is_file($autoloader)) {
        require $autoloader;
        break;
    }
}

$response = (new Probe())->respond($_SERVER['REQUEST_METHOD'] ?? 'GET');

http_response_code($response->statusCode());

foreach ($response->headers() as $name => $value) {
    header($name . ': ' . $value);
}

echo $response->body();
