<?php

use App\Http\Controllers\TaskController;
use Illuminate\Support\Facades\Route;

Route::get('/task', [TaskController::class, "index"]);
Route::post('/task/create', [TaskController::class, "store"]);
Route::get('/tasks/export', [TaskController::class, 'export']);
Route::get('/chart', [TaskController::class, 'chart']);