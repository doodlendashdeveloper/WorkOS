<?php

namespace App\Providers;

use App\Support\WorkOSStore;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(WorkOSStore::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Keep indexed/varchar columns within the 1000-byte InnoDB key limit
        // on MySQL/MariaDB builds with the legacy index length (utf8mb4 = 4 bytes/char).
        Schema::defaultStringLength(191);

        View::composer('*', function ($view) {
            $store = app(WorkOSStore::class);
            $request = request();
            $user = $store->currentUser();
            $role = $user['role'] ?? 'Employee';
            $timerTask = null;
            $timerTaskId = $store->data['activeTimer']['taskId'] ?? null;
            if ($timerTaskId) {
                $timerTask = collect($store->data['tasks'])->firstWhere('id', $timerTaskId);
            }

            $view->with([
                'currentUser' => $user,
                'currentPath' => '/'.ltrim($request->path(), '/'),
                'currentQuery' => $request->query(),
                'isAdmin' => $role === 'Admin',
                'isManagerOrAdmin' => in_array($role, ['Admin', 'Manager'], true),
                'unreadNotificationsCount' => collect($store->data['notifications'] ?? [])->where('read', false)->count(),
                'unreadMessagesCount' => collect($store->data['channels'] ?? [])->sum('unread'),
                'notifications' => array_slice($store->data['notifications'] ?? [], 0, 6),
                'activeTimer' => $store->data['activeTimer'] ?? [],
                'activeTimerTask' => $timerTask,
                'activeTimerSeconds' => $store->activeTimerSeconds(),
                'orgSettings' => $store->data['orgSettings'] ?? [],
                'allEmployees' => $store->data['employees'] ?? [],
                'allProjects' => $store->data['projects'] ?? [],
                'allTasks' => $store->data['tasks'] ?? [],
            ]);
        });
    }
}
