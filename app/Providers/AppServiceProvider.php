<?php

namespace App\Providers;

use App\Policies\ReportPolicy;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // FR-01: listener RecordLogin otomatis terdiscovery dari app/Listeners
        // dan mencatat setiap login berhasil ke tabel logins.

        // Kemampuan yang tidak terikat model (panel owner & laporan keuangan FR-08).
        Gate::define('viewDashboard', [ReportPolicy::class, 'view']);
        Gate::define('viewReports', [ReportPolicy::class, 'view']);

        Paginator::defaultView('pagination');
    }
}
