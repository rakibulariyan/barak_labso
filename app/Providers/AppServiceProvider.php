<?php

namespace App\Providers;

use App\Models\Permission;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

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
        \Illuminate\Pagination\Paginator::useBootstrapFour();

        // Apply the lab's configured operating timezone. Without this, timestamps,
        // ID prefixes and "today" dashboards silently fall back to the server default.
        try {
            if (Schema::hasTable('settings')) {
                $configuredTimezone = \App\Models\Setting::get('app_timezone')
                    ?: \App\Models\Setting::get('timezone');

                if (is_string($configuredTimezone)
                    && $configuredTimezone !== ''
                    && in_array($configuredTimezone, timezone_identifiers_list(), true)) {
                    config(['app.timezone' => $configuredTimezone]);
                    date_default_timezone_set($configuredTimezone);
                }
            }
        } catch (\Throwable $e) {
            // Settings table is not available yet (migrations, fresh install).
        }

        if ($this->app->environment('production')) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }

        // Authoritative Gate::before authorization:
        // 1. Active users with 'admin' role get full super-admin access
        // 2. Active users with assigned permissions pass Gate checks dynamically
        \Illuminate\Support\Facades\Gate::before(function ($user, $ability) {
            if ($user && $user->status === 'active') {
                if ($user->hasRole('admin')) {
                    return true;
                }
                if ($user->hasPermission($ability)) {
                    return true;
                }
            }
        });

        // Register permissions as individual Gates for backward compatibility
        try {
            if (Schema::hasTable('permissions')) {
                $permissions = Permission::with('roles')->get();
                foreach ($permissions as $permission) {
                    \Illuminate\Support\Facades\Gate::define($permission->slug, function ($user) use ($permission) {
                        return $user->hasPermission($permission->slug);
                    });
                }
            }
        } catch (\Exception $e) {
            // Avoid failing during migrations
        }
    }
}
