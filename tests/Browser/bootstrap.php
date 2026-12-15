<?php

// Dipakai hanya oleh runner browser; tidak dimuat oleh public/index.php.
$fixtureRoot = getenv('TANIMART_BROWSER_DIR');
$fixtureRoot = $fixtureRoot ? realpath($fixtureRoot) : false;
if (!$fixtureRoot || !str_starts_with(basename($fixtureRoot), 'tanimart-browser-')
    || !is_file($fixtureRoot . '/browser-test.marker')
    || !str_starts_with(strtolower($fixtureRoot), strtolower(realpath(sys_get_temp_dir()) . DIRECTORY_SEPARATOR))) {
    throw new RuntimeException('Direktori browser testing tidak valid.');
}
putenv('APP_ENV=browser-testing');
putenv('APP_CONFIG_CACHE=' . $fixtureRoot . '/config.php');
putenv('APP_ROUTES_CACHE=' . $fixtureRoot . '/routes.php');
require __DIR__ . '/../../vendor/autoload.php';
$app = require __DIR__ . '/../../bootstrap/app.php';
$app->useEnvironmentPath($fixtureRoot);
$app->useStoragePath($fixtureRoot . '/storage');
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
config([
    'app.env' => 'browser-testing', 'app.debug' => false, 'app.url' => 'http://127.0.0.1:18770',
    'app.key' => 'base64:' . base64_encode(str_repeat('b', 32)),
    'database.default' => 'sqlite',
    'database.connections' => ['sqlite' => ['driver' => 'sqlite', 'database' => $fixtureRoot . '/browser.sqlite', 'prefix' => '', 'foreign_key_constraints' => true]],
    'session.driver' => 'file', 'session.files' => $fixtureRoot . '/storage/framework/sessions',
    'session.cookie' => 'tanimart_browser_test', 'session.secure' => false,
    'session.domain' => null, 'cache.default' => 'array', 'mail.default' => 'array',
    'queue.default' => 'sync', 'logging.default' => 'null', 'hashing.bcrypt.rounds' => 4,
    'view.compiled' => $fixtureRoot . '/storage/framework/views',
    'filesystems.disks.local.root' => $fixtureRoot . '/storage/app',
    'midtrans.server_key' => '', 'midtrans.client_key' => '', 'midtrans.signature_secret_key' => '',
    'midtrans.is_production' => false, 'midtrans.auto_refunds' => false, 'services.gemini.key' => '',
]);
$app['db']->purge('mysql');
if ($app['db']->connection()->getDriverName() !== 'sqlite'
    || $app['db']->connection()->getDatabaseName() !== $fixtureRoot . '/browser.sqlite') {
    throw new RuntimeException('Browser testing wajib memakai SQLite sementara.');
}
Illuminate\Support\Facades\Http::preventStrayRequests();
return $app;
