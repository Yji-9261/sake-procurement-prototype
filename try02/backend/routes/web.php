<?php

use App\Http\Controllers\SakeController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->name('sakes.')->group(function () {
    // Route::view('/home', 'sakes.index')->name('index');
    Route::get('/home', [SakeController::class, 'index'])->name('index');
    Route::view('/sakes/create', 'sakes.create')->name('create');
    Route::view('/sakes/{id}/edit', 'sakes.edit')->whereNumber('id')->name('edit');
    Route::view('/sakes/receipt', 'sakes.receipt')->name('receipt');
});
