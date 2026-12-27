<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Safaricom can't send our form token. The page trusts nothing in the message; see MpesaController.
        $middleware->validateCsrfTokens(except: ['mpesa/callback']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();

// Windows app: settings, database and uploads live outside the program folder,
// so updating or reinstalling never touches them.
if ($dataDir = getenv('LIQUOR_DATA_DIR')) {
    $app->useEnvironmentPath($dataDir);
    $app->useStoragePath($dataDir.'/storage');
}

return $app;
