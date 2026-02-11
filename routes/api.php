<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CommentController;
use App\Http\Controllers\Api\ProjectController;
use App\Http\Controllers\Api\TaskController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Routes (No authentication required)
|--------------------------------------------------------------------------
*/
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

/*
|--------------------------------------------------------------------------
| Protected Routes (Require Sanctum token)
|--------------------------------------------------------------------------
| All routes inside this group require a valid Bearer token.
| The 'log.activity' middleware logs every request.
*/
Route::middleware(['auth:sanctum', 'log.activity'])->group(function () {

    // ── Auth ───────────────────────────────────────────────
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    // ── Projects ───────────────────────────────────────────
    // Anyone authenticated can view projects
    Route::get('/projects', [ProjectController::class, 'index']);
    Route::get('/projects/{project}', [ProjectController::class, 'show']);

    // Only admins can create/update/delete projects
    Route::middleware('role:admin')->group(function () {
        Route::post('/projects', [ProjectController::class, 'store']);
        Route::put('/projects/{project}', [ProjectController::class, 'update']);
        Route::delete('/projects/{project}', [ProjectController::class, 'destroy']);
    });

    // ── Tasks ──────────────────────────────────────────────
    // Anyone authenticated can view tasks
    Route::get('/projects/{project}/tasks', [TaskController::class, 'index']);
    Route::get('/tasks/{task}', [TaskController::class, 'show']);

    // Only managers can create/delete tasks
    Route::middleware('role:manager,admin')->group(function () {
        Route::post('/projects/{project}/tasks', [TaskController::class, 'store']);
        Route::delete('/tasks/{task}', [TaskController::class, 'destroy']);
    });

    // Manager or assigned user can update (checked in UpdateTaskRequest::authorize())
    Route::put('/tasks/{task}', [TaskController::class, 'update']);

    // ── Comments ───────────────────────────────────────────
    // Any authenticated user can view and add comments
    Route::get('/tasks/{task}/comments', [CommentController::class, 'index']);
    Route::post('/tasks/{task}/comments', [CommentController::class, 'store']);
});
