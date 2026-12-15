<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('login', fn ($request) => Limit::perMinute(5)->by($request->ip()));
        VerifyEmail::toMailUsing(fn (object $notifiable, string $url) => (new MailMessage)
            ->subject('Verifikasi email MILL PADEL')
            ->greeting('Halo '.$notifiable->nama.'!')
            ->line('Klik tombol berikut untuk memastikan alamat email ini milik kamu.')
            ->action('Verifikasi email', $url)
            ->line('Tautan ini hanya berlaku selama 60 menit.'));

        if (app()->environment('production')) {
            URL::forceScheme('https');
        }
    }
}
