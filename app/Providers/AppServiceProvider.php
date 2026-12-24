<?php

namespace App\Providers;

use App\Models\Organizer;
use App\Models\Report;
use App\Models\Reseller;
use App\Models\User;
use App\Services\Installer;
use App\Services\Push\PushTransport;
use App\Services\Push\WebPushTransport;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Installer::class);
        $this->app->bind(PushTransport::class, WebPushTransport::class);
    }

    public function boot(): void
    {
        View::composer('admin._subnav', fn ($view) => $view->with('openReports', Report::where('status', 'open')->count()));

        Gate::define('platform-admin', fn (User $user) => $user->is_platform_admin);
        Gate::define('manage-reseller', fn (User $user, Reseller $reseller) => $user->canManageReseller($reseller));
        Gate::define('manage-organizer', fn (User $user, Organizer $organizer) => $user->canManageOrganizer($organizer));
        Gate::define('sell-organizer', fn (User $user, Organizer $organizer) => $user->canSellAt($organizer));
        Gate::define('scan-organizer', fn (User $user, Organizer $organizer) => $user->canScanAt($organizer));
        Gate::define('access-organizer', fn (User $user, Organizer $organizer) => $user->canAccessOrganizer($organizer));
    }
}
