<?php

use App\Http\Controllers\CardAppController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\ReceiptOcrController;
use App\Http\Controllers\SakeController;
use App\Http\Controllers\SakeLabelController;
use App\Http\Controllers\SakeQrController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/home');

Route::get('/cards', [CardAppController::class, 'index'])->name('cards.index');
Route::redirect('/cards/index.html', '/cards');
Route::redirect('/cards/sake-card-detail.html', '/cards');
Route::get('/cards/{asset}', [CardAppController::class, 'asset'])
    ->where('asset', '.+')->name('cards.asset');

Route::get('/qr/{number}', [SakeQrController::class, 'scan'])
    ->whereNumber('number')
    ->middleware(['signed:relative', 'cache.headers:private;no_store'])
    ->name('qr.scan');

Route::get('/qr/{store}/{number}', [SakeQrController::class, 'legacyScan'])
    ->whereNumber(['store', 'number'])
    ->middleware(['signed:relative', 'cache.headers:private;no_store'])
    ->name('qr.legacy');

Route::middleware(['auth', 'cache.headers:private;no_store'])->name('sakes.')->group(function () {
    Route::view('/sakes/labels', 'sakes.labels')->name('labels');
    Route::post('/sakes/labels', [SakeLabelController::class, 'analyze'])->middleware('throttle:12,1')->name('labels.analyze');
    Route::post('/sakes/{sake}/labels', [SakeLabelController::class, 'update'])
        ->whereNumber('sake')->name('labels.update');
    Route::get('/sakes/{sake}/labels/{side}', [SakeLabelController::class, 'show'])
        ->whereNumber('sake')->whereIn('side', ['front', 'back'])->name('labels.show');
    Route::get('/sakes/qr', [SakeQrController::class, 'index'])->name('qr.index');
    Route::get('/sakes/qr/brands', [SakeQrController::class, 'brands'])->name('qr.brands');
    Route::post('/sakes/qr/preview', [SakeQrController::class, 'preview'])->name('qr.preview');
    Route::get('/sakes/qr/{date}', [SakeQrController::class, 'show'])
        ->where('date', '\d{4}-\d{2}-\d{2}')->name('qr.show');
    Route::get('/sakes/menu', [MenuController::class, 'index'])->name('menu');
    Route::put('/sakes/menu/{store}', [MenuController::class, 'save'])->whereNumber('store')->name('menu.save');
    Route::get('/sakes/menu/suggestions', [MenuController::class, 'suggestions'])->name('menu.suggestions');
    Route::get('/home', [SakeController::class, 'index'])->name('index');
    Route::get('/sakes/create', [SakeController::class, 'create'])->name('create');
    Route::get('/sakes/{id}/edit', [SakeController::class, 'edit'])->whereNumber('id')->name('edit');
    Route::post('/sakes', [SakeController::class, 'store'])->name('store');
    Route::delete('/sakes/{sake}', [SakeController::class, 'destroy'])->whereNumber('sake')->name('destroy');
    Route::put('/sakes/{sake}', [SakeController::class, 'update'])->whereNumber('sake')->name('update');
    Route::get('/sakes/receipt', [ReceiptOcrController::class, 'index'])->name('receipt.index');
});

Route::prefix('api/v1')->middleware('auth')->group(function () {
    Route::post('/sakes/receipt/analyze', [ReceiptOcrController::class, 'analyze'])->name('api.receipt.analyze');
    Route::post('/sakes/receipt/store', [ReceiptOcrController::class, 'store'])->name('api.receipt.store');
});
