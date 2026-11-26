<?php

use Illuminate\Support\Facades\Route;
use Modules\Permissions\Http\Controllers\PermissionsController;

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/permissions', [PermissionsController::class, 'index'])->middleware('permission:permissions.view');
    Route::post('/permissions', [PermissionsController::class, 'store'])->middleware('permission:permissions.create');
    Route::get('/permissions/{permission}', [PermissionsController::class, 'show'])->middleware('permission:permissions.view');
    Route::put('/permissions/{permission}', [PermissionsController::class, 'update'])->middleware('permission:permissions.update');
    Route::delete('/permissions/{permission}', [PermissionsController::class, 'destroy'])->middleware('permission:permissions.delete');
});
