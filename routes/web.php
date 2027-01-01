<?php

use App\Http\Controllers\Access\PermissionController;
use App\Http\Controllers\Access\RoleController;
use App\Http\Controllers\Access\UserController as AccessUserController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FileController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\MilestoneController;
use App\Http\Controllers\NoteController;
use App\Http\Controllers\ConversationController;
use App\Http\Controllers\PerformanceController;
use App\Http\Controllers\PeopleController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TimerController;
use App\Http\Controllers\UtilityController;
use App\Http\Controllers\VoiceCallController;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Guest routes — internal auth only, no public registration
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLogin'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);
    Route::get('/forgot-password', [PasswordResetController::class, 'showForgotForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])->name('password.email')->middleware('throttle:6,1');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->name('password.update');
});

Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');
Route::post('/impersonate/leave', [AccessUserController::class, 'leaveImpersonation'])
    ->middleware('auth')
    ->name('impersonate.leave');

Route::get('/files/{file}/office-source', [FileController::class, 'officeSource'])
    ->middleware('signed')
    ->name('files.office-source');

Route::middleware('auth')->group(function () {

// ==================== Dashboard ====================
Route::get('/', [DashboardController::class, 'index']);
Route::post('/approvals/{id}/decide', [DashboardController::class, 'decideApproval']);
Route::post('/switch-role', [UtilityController::class, 'switchRole']);

// ==================== Projects & Milestones ====================
Route::get('/projects', [ProjectController::class, 'index']);
Route::post('/projects', [ProjectController::class, 'store']);
Route::get('/projects/board', [ProjectController::class, 'board']);
Route::patch('/api/projects/{project}/status', [ProjectController::class, 'updateBoardStatus'])->name('api.projects.status');
Route::get('/projects/{project}/edit', [ProjectController::class, 'edit'])->name('projects.edit');
Route::put('/projects/{project}', [ProjectController::class, 'update'])->name('projects.update');
Route::delete('/projects/{project}', [ProjectController::class, 'destroy'])->name('projects.destroy');
Route::get('/projects/{project}', [ProjectController::class, 'show'])->name('projects.show');

Route::get('/milestones', [MilestoneController::class, 'index']);
Route::post('/milestones', [MilestoneController::class, 'store']);
Route::get('/milestones/{milestone}/edit', [MilestoneController::class, 'edit'])->name('milestones.edit');
Route::put('/milestones/{milestone}', [MilestoneController::class, 'update'])->name('milestones.update');
Route::delete('/milestones/{milestone}', [MilestoneController::class, 'destroy'])->name('milestones.destroy');
Route::post('/milestones/{milestone}/toggle', [MilestoneController::class, 'toggle'])->name('milestones.toggle');

// ==================== Tasks & Kanban ====================
Route::get('/tasks', [TaskController::class, 'index']);
Route::post('/tasks', [TaskController::class, 'store']);
Route::get('/tasks/{task}', [TaskController::class, 'show'])->name('tasks.show');
Route::get('/tasks/{task}/edit', [TaskController::class, 'edit'])->name('tasks.edit');
Route::post('/tasks/{task}/update', [TaskController::class, 'update'])->name('tasks.update');
Route::put('/tasks/{task}', [TaskController::class, 'update']);
Route::delete('/tasks/{task}', [TaskController::class, 'destroy'])->name('tasks.destroy');
Route::post('/tasks/{task}/subtasks', [TaskController::class, 'addSubtask'])->name('tasks.subtasks.store');
Route::post('/tasks/{task}/subtasks/{subtask}/toggle', [TaskController::class, 'toggleSubtask'])->name('tasks.subtasks.toggle');
Route::post('/tasks/{task}/comments', [TaskController::class, 'addComment'])->name('tasks.comments.store');
Route::get('/kanban', [TaskController::class, 'kanban'])->name('kanban');
Route::patch('/api/tasks/{task}/status', [TaskController::class, 'updateStatus'])->name('api.tasks.status');

// ==================== People ====================
Route::get('/employees', [\App\Http\Controllers\EmployeeController::class, 'index']);
Route::get('/employees/create', [\App\Http\Controllers\EmployeeController::class, 'create']);
Route::post('/employees', [\App\Http\Controllers\EmployeeController::class, 'store']);
Route::get('/employees/{employee}/edit', [\App\Http\Controllers\EmployeeController::class, 'edit']);
Route::put('/employees/{employee}', [\App\Http\Controllers\EmployeeController::class, 'update']);
Route::post('/employees/{employee}/status', [\App\Http\Controllers\EmployeeController::class, 'updateStatus']);
Route::get('/employees/{employee}', [\App\Http\Controllers\EmployeeController::class, 'show'])->name('employees.show');
Route::get('/departments', [\App\Http\Controllers\DepartmentController::class, 'index']);
Route::get('/departments/create', [\App\Http\Controllers\DepartmentController::class, 'create']);
Route::post('/departments', [\App\Http\Controllers\DepartmentController::class, 'store']);
Route::get('/departments/{department}/edit', [\App\Http\Controllers\DepartmentController::class, 'edit']);
Route::put('/departments/{department}', [\App\Http\Controllers\DepartmentController::class, 'update']);
Route::post('/departments/{department}/designations', [\App\Http\Controllers\DepartmentController::class, 'storeDesignation'])->name('departments.designations.store');
Route::get('/departments/{department}', [\App\Http\Controllers\DepartmentController::class, 'show'])->name('departments.show');

Route::get('/teams', [\App\Http\Controllers\TeamController::class, 'index']);
Route::get('/teams/create', [\App\Http\Controllers\TeamController::class, 'create']);
Route::post('/teams', [\App\Http\Controllers\TeamController::class, 'store']);
Route::get('/teams/{team}/edit', [\App\Http\Controllers\TeamController::class, 'edit']);
Route::put('/teams/{team}', [\App\Http\Controllers\TeamController::class, 'update']);
Route::post('/teams/{team}/members', [\App\Http\Controllers\TeamController::class, 'addMember']);
Route::delete('/teams/{team}/members/{employee}', [\App\Http\Controllers\TeamController::class, 'removeMember']);
Route::get('/teams/{team}', [\App\Http\Controllers\TeamController::class, 'show'])->name('teams.show');
Route::get('/api/departments/{department}/employees', [\App\Http\Controllers\TeamController::class, 'employeesByDepartment'])->name('departments.employees');
Route::get('/timeline', [PeopleController::class, 'timeline']);

// ==================== Attendance & Time ====================
Route::get('/attendance', [\App\Http\Controllers\AttendanceController::class, 'index']);
Route::post('/attendance/action', [\App\Http\Controllers\AttendanceController::class, 'action']);
Route::post('/attendance/{session}/corrections', [\App\Http\Controllers\AttendanceController::class, 'requestCorrection']);
Route::post('/attendance/corrections/{correction}/review', [\App\Http\Controllers\AttendanceController::class, 'reviewCorrection']);
Route::get('/attendance/{session}', [\App\Http\Controllers\AttendanceController::class, 'show'])->name('attendance.show');
Route::get('/time-tracking', [PeopleController::class, 'timeIndex']);
Route::post('/time-logs', [PeopleController::class, 'storeTimeLog']);

// ==================== Timer API ====================
Route::post('/api/timer/start', [TimerController::class, 'start']);
Route::post('/api/timer/pause', [TimerController::class, 'pause']);
Route::post('/api/timer/stop', [TimerController::class, 'stop']);

// ==================== Performance ====================
Route::get('/kpis', [\App\Http\Controllers\KpiController::class, 'index']);
Route::post('/kpis/templates', [\App\Http\Controllers\KpiController::class, 'storeTemplate']);
Route::post('/kpis/periods', [\App\Http\Controllers\KpiController::class, 'storePeriod']);
Route::post('/kpis/calculate', [\App\Http\Controllers\KpiController::class, 'calculate']);
Route::post('/kpis/actuals', [\App\Http\Controllers\KpiController::class, 'updateActual']);
Route::post('/kpis/approve', [\App\Http\Controllers\KpiController::class, 'approve']);
Route::get('/reviews', [\App\Http\Controllers\ReviewController::class, 'index']);
Route::post('/reviews/cycles', [\App\Http\Controllers\ReviewController::class, 'storeCycle']);
Route::post('/reviews/cycles/{cycle}/status', [\App\Http\Controllers\ReviewController::class, 'setCycleStatus']);
Route::post('/reviews/{review}/self-assess', [\App\Http\Controllers\ReviewController::class, 'selfAssess']);
Route::post('/reviews/{review}/manager-review', [\App\Http\Controllers\ReviewController::class, 'managerReview']);
Route::post('/reviews/{review}/finalize', [\App\Http\Controllers\ReviewController::class, 'finalize']);
Route::post('/reviews/{review}/comments', [\App\Http\Controllers\ReviewController::class, 'storeComment']);
Route::get('/reports', [PerformanceController::class, 'reports']);
Route::get('/analytics', [PerformanceController::class, 'analytics']);
Route::get('/reports/export', [PerformanceController::class, 'exportReports']);

// ==================== Files, Calendar, Notes, Messages ====================
Route::get('/files', [FileController::class, 'index']);
Route::post('/files', [FileController::class, 'store']);
Route::post('/files/folders', [FileController::class, 'storeFolder'])->name('files.folders.store');
Route::put('/files/folders/{folder}', [FileController::class, 'updateFolder'])->name('files.folders.update');
Route::delete('/files/folders/{folder}', [FileController::class, 'destroyFolder'])->name('files.folders.destroy');
Route::post('/files/folders/{folder}/pin', [FileController::class, 'verifyFolderPin'])->name('files.folder.pin');
Route::get('/files/folders/{folder}/security', [FileController::class, 'folderSecurity'])->name('files.folder.security');
Route::post('/files/folders/{folder}/security', [FileController::class, 'updateFolderSecurity'])->name('files.folder.security.update');
Route::get('/files/{file}/view', [FileController::class, 'view'])->name('files.view');
Route::get('/files/{file}/download', [FileController::class, 'download'])->name('files.download');
Route::delete('/files/{file}', [FileController::class, 'destroy'])->name('files.destroy');
Route::post('/files/{file}/project', [FileController::class, 'linkProject'])->name('files.project');

Route::get('/calendar', [CalendarController::class, 'index']);
Route::post('/calendar', [CalendarController::class, 'store']);
Route::put('/calendar/{event}', [CalendarController::class, 'update']);
Route::delete('/calendar/{event}', [CalendarController::class, 'destroy']);

Route::get('/notes', [NoteController::class, 'index']);
Route::post('/notes', [NoteController::class, 'store']);
Route::post('/notes/{note}/update', [NoteController::class, 'update']);
Route::post('/notes/{note}/pin', [NoteController::class, 'pin']);
Route::post('/notes/{note}/favorite', [NoteController::class, 'favorite']);
Route::post('/notes/{note}/restore', [NoteController::class, 'restore']);
Route::delete('/notes/{note}/force', [NoteController::class, 'forceDestroy']);
Route::delete('/notes/{note}', [NoteController::class, 'destroy'])->name('notes.destroy');
Route::post('/notes/{note}/shares', [NoteController::class, 'share']);
Route::delete('/notes/{note}/shares/{share}', [NoteController::class, 'unshare']);
Route::post('/notes/{note}/versions/{version}/restore', [NoteController::class, 'restoreVersion']);

Route::get('/messages', [ConversationController::class, 'index']);
Route::get('/calls/history', [VoiceCallController::class, 'history'])->name('calls.history');
Route::post('/messages/conversations', [ConversationController::class, 'store']);
Route::post('/api/messages', [MessageController::class, 'store']);
Route::post('/api/messages/{message}/react', [MessageController::class, 'react']);
Route::post('/api/messages/{message}/reply', [MessageController::class, 'reply']);
Route::post('/api/messages/{message}/update', [MessageController::class, 'update']);
Route::delete('/api/messages/{message}', [MessageController::class, 'destroy']);
Route::get('/api/messages/attachments/{attachment}', [MessageController::class, 'attachment']);
Route::get('/api/messages/poll', [MessageController::class, 'poll']);
Route::get('/api/conversations/{conversation}/updates', [ConversationController::class, 'updates'])->name('api.conversations.updates');
Route::post('/api/conversations/{conversation}/voice-calls', [VoiceCallController::class, 'start'])->name('voice-calls.start');
Route::get('/api/voice-calls/incoming', [VoiceCallController::class, 'incoming'])->name('voice-calls.incoming');
Route::get('/api/voice-calls/{call}', [VoiceCallController::class, 'show'])->name('voice-calls.show');
Route::post('/api/voice-calls/{call}/accept', [VoiceCallController::class, 'accept'])->name('voice-calls.accept');
Route::post('/api/voice-calls/{call}/decline', [VoiceCallController::class, 'decline'])->name('voice-calls.decline');
Route::post('/api/voice-calls/{call}/leave', [VoiceCallController::class, 'leave'])->name('voice-calls.leave');

// ==================== Administration ====================
Route::get('/admin/settings', [AdminController::class, 'settings']);
Route::post('/admin/settings', [AdminController::class, 'updateSettings']);
Route::get('/admin/activity-logs', [AdminController::class, 'activityLogs']);

// ==================== Utility APIs ====================
Route::post('/api/notifications/read-all', [UtilityController::class, 'notificationsReadAll']);
Route::get('/api/search', [UtilityController::class, 'search']);

// ==================== Personal Settings ====================
Route::prefix('settings')->name('settings.')->group(function () {
    Route::get('/profile', [SettingsController::class, 'profile'])->name('profile');
    Route::post('/profile', [SettingsController::class, 'updateProfile'])->name('profile.update');
    Route::get('/security', [SettingsController::class, 'security'])->name('security');
    Route::post('/security/password', [SettingsController::class, 'updatePassword'])->name('password.update');
    Route::post('/security/2fa/start', [SettingsController::class, 'startTwoFactor'])->name('2fa.start');
    Route::post('/security/2fa/confirm', [SettingsController::class, 'confirmTwoFactor'])->name('2fa.confirm');
    Route::post('/security/2fa/disable', [SettingsController::class, 'disableTwoFactor'])->name('2fa.disable');
    Route::post('/security/2fa/recovery-codes', [SettingsController::class, 'regenerateRecoveryCodes'])->name('2fa.recovery');
    Route::post('/security/sessions/{sessionId}/revoke', [SettingsController::class, 'revokeSession'])->name('sessions.revoke');
    Route::post('/security/sessions/revoke-others', [SettingsController::class, 'revokeOtherSessions'])->name('sessions.revoke-others');
    Route::post('/security/deactivate', [SettingsController::class, 'deactivate'])->name('deactivate');
    Route::get('/notifications', [SettingsController::class, 'notifications'])->name('notifications');
    Route::post('/notifications', [SettingsController::class, 'updateNotifications'])->name('notifications.update');
});

// ==================== Access Administration (RBAC) ====================
Route::middleware('role:Super Admin|Management|HR')->prefix('admin')->name('admin.')->group(function () {
    Route::get('/users', [AccessUserController::class, 'index'])->name('users.index');
    Route::get('/users/create', [AccessUserController::class, 'create'])->name('users.create');
    Route::post('/users', [AccessUserController::class, 'store'])->name('users.store');
    Route::get('/users/{user}/edit', [AccessUserController::class, 'edit'])->name('users.edit');
    Route::put('/users/{user}', [AccessUserController::class, 'update'])->name('users.update');
    Route::post('/users/{user}/activate', [AccessUserController::class, 'activate'])->name('users.activate');
    Route::post('/users/{user}/deactivate', [AccessUserController::class, 'deactivate'])->name('users.deactivate');
    Route::post('/users/{user}/impersonate', [AccessUserController::class, 'impersonate'])->name('users.impersonate');

    Route::get('/roles', [RoleController::class, 'index'])->name('roles.index');
    Route::get('/roles/create', [RoleController::class, 'create'])->name('roles.create');
    Route::post('/roles', [RoleController::class, 'store'])->name('roles.store');
    Route::put('/roles/{role}', [RoleController::class, 'update'])->name('roles.update');
    Route::delete('/roles/{role}', [RoleController::class, 'destroy'])->name('roles.destroy');

    Route::get('/permissions', [PermissionController::class, 'index'])->name('permissions.index');
});

// ==================== 404 ====================
Route::fallback(function () {
    return response()->view('errors.404', [
        'title' => 'Page Not Found',
        'breadcrumbs' => [['label' => '404']],
    ], 404);
});

// ==================== Development Routes ====================
Route::get('/run-migrations', function () {
    Artisan::call('migrate', ['--force' => true]);

    return nl2br(Artisan::output());
});

// Route::get('/fresh-migrations', function () {
//     Artisan::call('migrate:fresh', ['--force' => true]);

//     return nl2br(Artisan::output());
// });


// Route::get('/run-seeders', function () {
//     Artisan::call('db:seed', ['--force' => true]);

//     return nl2br(Artisan::output());
// });

Route::get('/storage-link', function () {
    $target = storage_path('app/public');
    $link = public_path('storage');

    if (file_exists($link)) {
        return 'Storage link or directory already exists.';
    }

    if (!File::exists($target)) {
        return 'Storage target directory does not exist.';
    }

    Artisan::call('storage:link');

    return nl2br(Artisan::output());
});

Route::get('/optimize-app', function () {
    Artisan::call('optimize');

    return nl2br(Artisan::output());
});

});
