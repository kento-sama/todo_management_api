<?php

use Illuminate\Support\Facades\Route;
use Modules\Users\Http\Controllers\UserAccessController;
use Modules\Users\Http\Controllers\UsersController;

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/users', [UsersController::class, 'index'])->middleware('permission:users.view');
    Route::post('/users', [UsersController::class, 'store'])->middleware('permission:users.create');
    Route::get('/users/{user}', [UsersController::class, 'show'])->middleware('permission:users.view');
    Route::put('/users/{user}', [UsersController::class, 'update'])->middleware('permission:users.update');
    Route::delete('/users/{user}', [UsersController::class, 'destroy'])->middleware('permission:users.delete');
    Route::post('/users/{user}/roles', [UserAccessController::class, 'assignRoles'])->middleware('permission:users.assign_roles');
    Route::delete('/users/{user}/roles', [UserAccessController::class, 'unassignRoles'])->middleware('permission:users.assign_roles');
    Route::post('/users/{user}/permissions', [UserAccessController::class, 'grantPermissions'])->middleware('permission:users.assign_permissions');
    Route::delete('/users/{user}/permissions', [UserAccessController::class, 'revokePermissions'])->middleware('permission:users.assign_permissions');
});
