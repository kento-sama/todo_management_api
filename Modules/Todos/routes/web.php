<?php

use Illuminate\Support\Facades\Route;
use Modules\Todos\Http\Controllers\TodosController;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::resource('todos', TodosController::class)->names('todos');
});
