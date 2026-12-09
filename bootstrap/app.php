<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Cron chara queue (shift change mail) chalay — response pathanor pore
        $middleware->appendToGroup('web', \App\Http\Middleware\RunDueQueueJobs::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
