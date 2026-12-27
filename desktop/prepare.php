<?php

// Runs every time the Windows app starts, before the server. Creates what is missing,
// backs up the database, then applies any new migrations. Never deletes shop data.

const BACKUPS_TO_KEEP = 14;

function stop(string $message): never
{
    echo $message, PHP_EOL;
    exit(1);
}

$data = str_replace('\\', '/', getenv('LIQUOR_DATA_DIR') ?: stop('LIQUOR_DATA_DIR is not set'));
$storage = "$data/storage";
$database = "$data/database.sqlite";

foreach (["$data/backups", "$data/logs", "$storage/app/private", "$storage/app/public", "$storage/logs",
    "$storage/framework/cache/data", "$storage/framework/sessions", "$storage/framework/views"] as $dir) {
    is_dir($dir) || mkdir($dir, 0777, true) || stop("Cannot create $dir");
}

if (! file_exists("$data/.env")) {
    // The till number offered on the first-run page, when the installer was built for one shop.
    $till = preg_replace('/\D/', '', (string) @file_get_contents(__DIR__.'/till.txt'));
    $key = 'base64:'.base64_encode(random_bytes(32));
    file_put_contents("$data/.env", <<<ENV
        APP_NAME="Liquor Store"
        APP_ENV=production
        APP_KEY=$key
        APP_DEBUG=false
        APP_TIMEZONE=Africa/Nairobi
        APP_URL=http://127.0.0.1:8391
        LOG_CHANNEL=daily
        LOG_LEVEL=warning
        DB_CONNECTION=sqlite
        DB_DATABASE="$database"
        SESSION_DRIVER=database
        SESSION_LIFETIME=720
        CACHE_STORE=database
        QUEUE_CONNECTION=sync
        MAIL_MAILER=log
        MPESA_TILL=$till

        ENV) || stop('Cannot write settings');
}

if (file_exists($database) && filesize($database) > 0) {
    // One backup a day, plus one before every version change.
    $version = trim((string) @file_get_contents(__DIR__.'/VERSION'));
    $backup = "$data/backups/shop-".date('Y-m-d')."-v$version.sqlite";
    file_exists($backup) || copy($database, $backup) || stop('Cannot back up the database');

    $backups = glob("$data/backups/shop-*.sqlite");
    sort($backups);
    array_map('unlink', array_slice($backups, 0, -BACKUPS_TO_KEEP));
} else {
    touch($database);
}

// Pages compiled by an older version
array_map('unlink', glob("$storage/framework/views/*.php"));

require __DIR__.'/www/vendor/autoload.php';
$app = require __DIR__.'/www/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);

try {
    $code = $kernel->call('migrate', ['--force' => true]);
    echo $kernel->output();
} catch (Throwable $e) {
    stop('Cannot update the database: '.$e->getMessage()); // the program shows a message instead of opening
}

exit($code);
