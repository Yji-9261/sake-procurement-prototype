<?php

use App\Http\Controllers\MenuController;
use App\Http\Controllers\ReceiptOcrController;
use App\Http\Controllers\SakeController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/home');

Route::middleware(['auth', 'cache.headers:private;no_store'])->name('sakes.')->group(function () {
    Route::get('/sakes/menu', MenuController::class)->name('menu');
    Route::get('/home', [SakeController::class, 'index'])->name('index');
    Route::get('/sakes/create', [SakeController::class, 'create'])->name('create');
    Route::get('/sakes/{id}/edit', [SakeController::class, 'edit'])->whereNumber('id')->name('edit');
    Route::post('/sakes', [SakeController::class, 'store'])->name('store');
    Route::put('/sakes/{sake}', [SakeController::class, 'update'])->whereNumber('sake')->name('update');
    Route::get('/sakes/receipt', [ReceiptOcrController::class, 'index'])->name('receipt.index');
});

Route::prefix('api/v1')->middleware('auth')->group(function () {
    Route::post('/sakes/receipt/analyze', [ReceiptOcrController::class, 'analyze'])->name('api.receipt.analyze');
    Route::post('/sakes/receipt/store', [ReceiptOcrController::class, 'store'])->name('api.receipt.store');
});
