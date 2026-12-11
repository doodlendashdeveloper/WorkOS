<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\CollaborationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MilestoneController;
use App\Http\Controllers\PerformanceController;
use App\Http\Controllers\PeopleController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TimerController;
use App\Http\Controllers\UtilityController;
use Illuminate\Support\Facades\Route;

// ==================== Dashboard ====================
Route::get('/', [DashboardController::class, 'index']);
Route::post('/approvals/{id}/decide', [DashboardController::class, 'decideApproval']);
Route::post('/switch-role', [UtilityController::class, 'switchRole']);

// ==================== Projects & Milestones ====================
Route::get('/projects', [ProjectController::class, 'index']);
Route::post('/projects', [ProjectController::class, 'store']);
Route::get('/projects/{id}', [ProjectController::class, 'show']);

Route::get('/milestones', [MilestoneController::class, 'index']);
Route::post('/milestones', [MilestoneController::class, 'store']);
Route::post('/milestones/{id}/toggle', [MilestoneController::class, 'toggle']);

// ==================== Tasks & Kanban ====================
Route::get('/tasks', [TaskController::class, 'index']);
Route::post('/tasks', [TaskController::class, 'store']);
Route::get('/tasks/{id}', [TaskController::class, 'show']);
Route::post('/tasks/{id}/update', [TaskController::class, 'update']);
Route::post('/tasks/{id}/subtasks', [TaskController::class, 'addSubtask']);
Route::post('/tasks/{id}/subtasks/{subId}/toggle', [TaskController::class, 'toggleSubtask']);
Route::post('/tasks/{id}/comments', [TaskController::class, 'addComment']);
Route::get('/kanban', [TaskController::class, 'kanban']);
Route::patch('/api/tasks/{id}/status', [TaskController::class, 'updateStatus']);

// ==================== People ====================
Route::get('/employees', [PeopleController::class, 'employeesIndex']);
Route::post('/employees', [PeopleController::class, 'storeEmployee']);
Route::get('/employees/{id}', [PeopleController::class, 'showEmployee']);
Route::get('/departments', [PeopleController::class, 'departments']);
Route::get('/timeline', [PeopleController::class, 'timeline']);

// ==================== Attendance & Time ====================
Route::get('/attendance', [PeopleController::class, 'attendanceIndex']);
Route::post('/attendance/action', [PeopleController::class, 'attendanceAction']);
Route::get('/time-tracking', [PeopleController::class, 'timeIndex']);
Route::post('/time-logs', [PeopleController::class, 'storeTimeLog']);

// ==================== Timer API ====================
Route::post('/api/timer/start', [TimerController::class, 'start']);
Route::post('/api/timer/pause', [TimerController::class, 'pause']);
Route::post('/api/timer/stop', [TimerController::class, 'stop']);

// ==================== Performance ====================
Route::get('/kpis', [PerformanceController::class, 'kpis']);
Route::post('/kpis', [PerformanceController::class, 'storeKpi']);
Route::get('/reviews', [PerformanceController::class, 'reviews']);
Route::post('/reviews', [PerformanceController::class, 'storeReview']);
Route::get('/reports', [PerformanceController::class, 'reports']);
Route::get('/reports/export', [PerformanceController::class, 'exportReports']);

// ==================== Files, Calendar, Notes, Messages ====================
Route::get('/files', [CollaborationController::class, 'filesIndex']);
Route::post('/files', [CollaborationController::class, 'storeFile']);

Route::get('/calendar', [CollaborationController::class, 'calendarIndex']);
Route::post('/calendar', [CollaborationController::class, 'storeEvent']);

Route::get('/notes', [CollaborationController::class, 'notesIndex']);
Route::post('/notes', [CollaborationController::class, 'storeNote']);
Route::post('/notes/{id}/update', [CollaborationController::class, 'updateNote']);
Route::post('/notes/{id}/pin', [CollaborationController::class, 'pinNote']);

Route::get('/messages', [CollaborationController::class, 'messagesIndex']);
Route::post('/api/messages', [CollaborationController::class, 'storeMessage']);
Route::post('/api/messages/{id}/react', [CollaborationController::class, 'reactMessage']);
Route::post('/api/messages/{id}/reply', [CollaborationController::class, 'replyMessage']);

// ==================== Administration ====================
Route::get('/admin/users', [AdminController::class, 'users']);
Route::post('/admin/users/{id}/role', [AdminController::class, 'updateRole']);
Route::get('/admin/roles', [AdminController::class, 'roles']);
Route::get('/admin/settings', [AdminController::class, 'settings']);
Route::post('/admin/settings', [AdminController::class, 'updateSettings']);
Route::get('/admin/activity-logs', [AdminController::class, 'activityLogs']);

// ==================== Utility APIs ====================
Route::post('/api/notifications/read-all', [UtilityController::class, 'notificationsReadAll']);
Route::get('/api/search', [UtilityController::class, 'search']);

// ==================== 404 ====================
Route::fallback(function () {
    return response()->view('errors.404', [
        'title' => 'Page Not Found',
        'breadcrumbs' => [['label' => '404']],
    ], 404);
});
