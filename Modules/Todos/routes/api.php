<?php

use Illuminate\Support\Facades\Route;
use Modules\Todos\Http\Controllers\TodosController;

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/todos', [TodosController::class, 'index'])->middleware('permission:todos.view');
    Route::post('/todos', [TodosController::class, 'store'])->middleware('permission:todos.create');
    Route::get('/todos/{todo}', [TodosController::class, 'show'])->middleware('permission:todos.view');
    Route::put('/todos/{todo}', [TodosController::class, 'update'])->middleware('permission:todos.update');
    Route::delete('/todos/{todo}', [TodosController::class, 'destroy'])->middleware('permission:todos.delete');
});
