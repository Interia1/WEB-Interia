<?php

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

if (($argv[1] ?? '') === 'mode') {
    echo config('scout.driver') === 'meilisearch' && rtrim(config('scout.meilisearch.host'), '/') === 'http://127.0.0.1:7700'
        ? 'local'
        : 'external';
    exit;
}

if (($argv[1] ?? '') !== 'serve' || empty($argv[2])) {
    fwrite(STDERR, "Neplatné spustenie Meilisearch.\n");
    exit(1);
}

$key = config('scout.meilisearch.key');
if ($key !== null && $key !== '') {
    putenv('MEILI_MASTER_KEY='.$key);
}
pcntl_exec($argv[2], ['--http-addr', '127.0.0.1:7700', '--db-path', storage_path('app/meilisearch')], getenv());
fwrite(STDERR, "Meilisearch sa nepodarilo spustiť.\n");
exit(1);
