<?php

use Illuminate\Support\Facades\Route;
use Modules\Roles\Http\Controllers\RoleAccessController;
use Modules\Roles\Http\Controllers\RolesController;

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/roles', [RolesController::class, 'index'])->middleware('permission:roles.view');
    Route::post('/roles', [RolesController::class, 'store'])->middleware('permission:roles.create');
    Route::get('/roles/{role}', [RolesController::class, 'show'])->middleware('permission:roles.view');
    Route::put('/roles/{role}', [RolesController::class, 'update'])->middleware('permission:roles.update');
    Route::delete('/roles/{role}', [RolesController::class, 'destroy'])->middleware('permission:roles.delete');
    Route::post('/roles/{role}/permissions', [RoleAccessController::class, 'grantPermissions'])->middleware('permission:roles.assign_permissions');
    Route::delete('/roles/{role}/permissions', [RoleAccessController::class, 'revokePermissions'])->middleware('permission:roles.assign_permissions');
});
