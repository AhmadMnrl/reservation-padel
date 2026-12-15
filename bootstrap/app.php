<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Console\Scheduling\Schedule;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withSchedule(function (Schedule $schedule): void {
        $schedule->call(fn () => app(\App\Services\Booking\ExpirePendingReservation::class)->expireDue())
            ->everyMinute();
        $schedule->call(function (): void {
            $now = now();
            \App\Models\Reservasi::query()->where('status', 'disetujui')->get()->each(function (\App\Models\Reservasi $reservation) use ($now): void {
                $date = substr((string) $reservation->getRawOriginal('tanggal'), 0, 10);
                $start = \Carbon\Carbon::createFromFormat('Y-m-d H:i:s', $date.' '.$reservation->jam_mulai, config('app.timezone'));
                $end = \Carbon\Carbon::createFromFormat('Y-m-d H:i:s', $date.' '.$reservation->jam_selesai, config('app.timezone'));
                if ($end->lte($start)) {
                    $end->addDay();
                }
                if ($end->lte($now)) {
                    $reservation->update(['status' => 'selesai']);
                }
            });
        })
            ->everyMinute();
    })
    ->withMiddleware(function (Middleware $middleware): void {
    // Trust Railway reverse proxy
    $middleware->trustProxies(at: '*');

    // Keep CSRF protection enabled
    $middleware->validateCsrfTokens(except: [
        'midtrans/notification',
    ]);

    $middleware->alias([
        'admin' => \App\Http\Middleware\EnsureUserIsAdmin::class,
        'player' => \App\Http\Middleware\EnsurePlayer::class,
        'nonadmin' => \App\Http\Middleware\RedirectAdminsToDashboard::class,
    ]);

    $middleware->web(append: [
        \App\Http\Middleware\HandleInertiaRequests::class,
    ]);
})
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
