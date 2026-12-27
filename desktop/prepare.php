<?php

// Runs once inside the installer, with the answers typed there (LIQUOR_SETUP_...), and every time the
// Windows app starts, before the server. Creates what is missing,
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

// The installer was asked to bring in the shop's data from an older copy of this system.
if ($old = rtrim(str_replace('\\', '/', (string) getenv('LIQUOR_SETUP_IMPORT')), '/')) {
    $source = "$old/database/database.sqlite";
    file_exists($source) || stop('There is no shop data in that folder.');
    $copy = "$data/database.importing";
    file_exists($copy) && unlink($copy);
    try {
        $db = new PDO("sqlite:$source", null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $users = (int) $db->query('SELECT COUNT(*) FROM users')->fetchColumn();
        $db->query('SELECT COUNT(*) FROM products')->fetchColumn();
        $db->exec('VACUUM INTO '.$db->quote($copy)); // a complete copy, even if the old system is open
        $db = null;
    } catch (Throwable $e) {
        stop('The old shop data could not be read: '.$e->getMessage());
    }
    $users > 0 || stop('The old shop data has no users in it.');

    // What was here before is kept, not deleted.
    file_exists($database) && ! rename($database, "$data/backups/before-import-".date('Y-m-d-His').'.sqlite') && stop('Close Liquor Store, then run the installer again.');
    rename($copy, $database) || stop('The shop data could not be put in place.');

    foreach (['private', 'public'] as $kind) { // delivery receipts and product pictures
        if (is_dir($from = "$old/storage/app/$kind")) {
            foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($from, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST) as $path => $file) {
                $to = "$storage/app/$kind/".str_replace('\\', '/', substr($path, strlen($from) + 1));
                $file->isDir() ? (is_dir($to) || mkdir($to, 0777, true)) : copy($path, $to);
            }
        }
    }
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

    if ($code === 0 && getenv('LIQUOR_SETUP_SHOP')) {
        $answers = ['shop_name' => getenv('LIQUOR_SETUP_SHOP'), 'till' => getenv('LIQUOR_SETUP_TILL') ?: null];
        $setup = $app->make(App\Services\FirstSetup::class);
        if (App\Models\User::exists()) {
            validator($answers, App\Services\FirstSetup::shopRules())->validate();
            $setup->shop($answers);
        } else {
            $password = getenv('LIQUOR_SETUP_PASSWORD');
            $answers += ['name' => getenv('LIQUOR_SETUP_NAME'), 'email' => getenv('LIQUOR_SETUP_EMAIL'), 'password' => $password, 'password_confirmation' => $password];
            $setup->create(validator($answers, App\Services\FirstSetup::rules())->validate());
        }
    }
} catch (Illuminate\Validation\ValidationException $e) {
    stop($e->validator->errors()->first());
} catch (Throwable $e) {
    stop('Cannot update the database: '.$e->getMessage()); // the program shows a message instead of opening
}

exit($code);
