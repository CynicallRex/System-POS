<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Console\Scheduling\Schedule;
use App\Console\Commands\CerrarCajasCommand;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )

    ->withCommands([
        CerrarCajasCommand::class,
    ])

    ->withSchedule(function (Schedule $schedule) {

        // 20:00 - Bloquear nuevos pedidos
        $schedule->command('cajas:cierre-automatico --fase=1')
            ->dailyAt('20:00')
            ->timezone('America/La_Paz');

        // 20:01 - Cierre definitivo
        $schedule->command('cajas:cierre-automatico --fase=2')
            ->dailyAt('20:01')
            ->timezone('America/La_Paz');

    })

    ->withMiddleware(function (Middleware $middleware): void {
        //
    })

    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })

    ->create();