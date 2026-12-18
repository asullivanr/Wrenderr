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
        // A restore preview is a POST. Send form errors back to a page the browser can reload.
        $exceptions->render(function (\Illuminate\Validation\ValidationException $error, \Illuminate\Http\Request $request) {
            if ($request->is('setup','setup/backup')) {
                $error->redirectTo('/setup');
            } elseif ($request->is('admin/backups','admin/backups/*')) {
                $error->redirectTo('/admin/backups');
            }
        });
        $exceptions->report(function (Throwable $error) {
            try {
                App\Activity::record('Application error');
            } catch (Throwable) {
                error_log(date('c').' '.get_class($error).PHP_EOL, 3, '/logs/application.log');
            }
            return false;
        });
    })->create();


