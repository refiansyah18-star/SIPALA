<?php

namespace App\Providers;

use App\Services\NotificationService;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;
use Throwable;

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
        Paginator::defaultView('vendor.pagination.sipala');
        Paginator::defaultSimpleView('vendor.pagination.sipala-simple');

        // Pengecekan otomatis di latar belakang (setelah response dikirim) untuk pengingat rating mingguan (7 hari)
        if (!$this->app->runningInConsole()) {
            $this->app->terminating(function () {
                try {
                    if (Cache::add('sipala_auto_rating_reminder_check', true, now()->addHours(6))) {
                        Cache::lock('sipala_rating_reminder_dispatch', 120)->get(function () {
                            app(NotificationService::class)->sendDueRatingReminders(7, false);
                        });
                    }
                } catch (Throwable $e) {
                    Log::warning('Pengecekan pengingat rating otomatis gagal', [
                        'error' => $e->getMessage(),
                    ]);
                }
            });
        }
    }
}
