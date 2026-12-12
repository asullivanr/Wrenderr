<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(web: __DIR__.'/../routes/web.php', commands: __DIR__.'/../routes/console.php')
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->prepend(App\Access::class);
        $middleware->trimStrings(except: ['password', 'password_confirmation', 'markdown']);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->dontFlash(['password', 'password_confirmation', 'setup_token']);
        $exceptions->report(function (Throwable $error) {
            error_log(date('c').' '.get_class($error).PHP_EOL, 3, '/logs/application.log');
            return false;
        });
    })->create();


