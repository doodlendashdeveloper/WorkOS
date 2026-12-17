<?php

namespace App\Providers;

use App\Models\Organization\Department;
use App\Models\Organization\EmployeeProfile;
use App\Models\Organization\Team;
use App\Models\Products\Product;
use App\Models\Projects\Project;
use App\Models\User;
use App\Policies\DepartmentPolicy;
use App\Policies\EmployeeProfilePolicy;
use App\Policies\FilePolicy;
use App\Policies\MilestonePolicy;
use App\Policies\ProductPolicy;
use App\Policies\ProjectPolicy;
use App\Policies\TaskPolicy;
use App\Policies\TeamPolicy;
use App\Policies\UserPolicy;
use App\Support\WorkOSStore;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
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
        Paginator::useBootstrapFive();

        // Keep indexed/varchar columns within the 1000-byte InnoDB key limit
        // on MySQL/MariaDB builds with the legacy index length (utf8mb4 = 4 bytes/char).
        Schema::defaultStringLength(191);

        // Policy registration (explicit: models live in domain sub-namespaces).
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(EmployeeProfile::class, EmployeeProfilePolicy::class);
        Gate::policy(Department::class, DepartmentPolicy::class);
        Gate::policy(Team::class, TeamPolicy::class);
        Gate::policy(Product::class, ProductPolicy::class);
        Gate::policy(Project::class, ProjectPolicy::class);
        Gate::policy(\App\Models\Tasks\Task::class, TaskPolicy::class);
        Gate::policy(\App\Models\Projects\Milestone::class, MilestonePolicy::class);
        Gate::policy(\App\Models\FileManagement\File::class, FilePolicy::class);
        Gate::policy(\App\Models\FileManagement\Folder::class, FilePolicy::class);
        Gate::policy(\App\Models\Calendar\CalendarEvent::class, \App\Policies\CalendarEventPolicy::class);
        Gate::policy(\App\Models\Notes\Note::class, \App\Policies\NotePolicy::class);
        Gate::policy(\App\Models\Messaging\Conversation::class, \App\Policies\ConversationPolicy::class);
        Gate::policy(\App\Models\Messaging\Message::class, \App\Policies\MessagePolicy::class);
        Gate::policy(\Spatie\Permission\Models\Role::class, \App\Policies\RolePolicy::class);
        Gate::policy(\Spatie\Permission\Models\Permission::class, \App\Policies\PermissionPolicy::class);

        // Super Admin bypasses all authorization checks.
        Gate::before(function ($user, string $ability) {
            return $user->hasRole('Super Admin') ? true : null;
        });

        View::composer('*', function ($view) {
            $store = app(WorkOSStore::class);
            $request = request();
            $authUser = $request->user();
            // Prefer the DB-backed employee profile; fall back to the legacy store.
            $profile = $authUser?->employeeProfile;
            $user = $profile ? getEmployeeById($profile->id) : $store->currentUser();
            $role = $authUser?->roles->first()?->name ?? $user['role'] ?? 'Employee';
            $timerTask = null;
            $timerState = [];
            $timerSeconds = 0;
            if ($authUser) {
                $timer = app(\App\Services\TimerService::class);
                $timerState = $timer->state($authUser);
                $timerSeconds = $timer->seconds($authUser);
                if ($timerState['taskId'] ?? null) {
                    $timerTask = \App\Models\Tasks\Task::find($timerState['taskId']);
                }
            }

            $view->with([
                'authUser' => $authUser,
                'currentUser' => $user,
                'currentPath' => '/'.ltrim($request->path(), '/'),
                'currentQuery' => $request->query(),
                'isAdmin' => $authUser?->hasAnyRole(['Super Admin', 'Management', 'HR']) ?? ($role === 'Admin'),
                'isManagerOrAdmin' => $authUser
                    ? $authUser->hasAnyRole(['Super Admin', 'Management', 'HR', 'Project Manager', 'Department Head', 'Team Lead'])
                    : in_array($role, ['Admin', 'Manager'], true),
                'unreadNotificationsCount' => $authUser
                    ? $authUser->unreadNotifications()->count()
                    : collect($store->data['notifications'] ?? [])->where('read', false)->count(),
                'unreadMessagesCount' => $authUser
                    ? app(\App\Services\ConversationService::class)->totalUnread($authUser)
                    : collect($store->data['channels'] ?? [])->sum('unread'),
                'notifications' => $authUser
                    ? $authUser->notifications()->latest()->limit(6)->get()->map(fn ($n) => [
                        'id' => $n->id,
                        'title' => $n->data['title'] ?? 'Notification',
                        'detail' => $n->data['detail'] ?? '',
                        'time' => optional($n->created_at)->diffForHumans(),
                        'read' => $n->read_at !== null,
                        'href' => $n->data['href'] ?? '#',
                    ])->all()
                    : array_slice($store->data['notifications'] ?? [], 0, 6),
                'activeTimer' => $timerState,
                'activeTimerTask' => $timerTask,
                'activeTimerSeconds' => $timerSeconds,
                'orgSettings' => $store->data['orgSettings'] ?? [],
                'allEmployees' => EmployeeProfile::with('user')->orderBy('employee_code')->get(),
                'allProjects' => Project::orderBy('name')->get(),
                'allTasks' => \App\Models\Tasks\Task::with('status')->latest()->limit(200)->get(),
                'allDepartments' => Department::orderBy('name')->get(['id', 'name']),
            ]);
        });
    }
}
