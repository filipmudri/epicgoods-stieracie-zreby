<?php

use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ScratchSettingsController;
use App\Http\Controllers\ScratchTicketController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/marketing/stieracie-zreby');

// Administrácia – nastavenie výhier a pravdepodobností
Route::get('/marketing/stieracie-zreby', [ScratchSettingsController::class, 'edit'])
    ->name('scratch.settings.edit');
Route::put('/marketing/stieracie-zreby', [ScratchSettingsController::class, 'update'])
    ->name('scratch.settings.update');
Route::post('/marketing/stieracie-zreby/nahlad', [ScratchTicketController::class, 'preview'])
    ->middleware('throttle:60,1')
    ->name('scratch.tickets.preview');

// Zákaznícka časť – simulácia nákupu
Route::get('/objednavka', [CheckoutController::class, 'create'])->name('checkout.create');
Route::post('/objednavka', [CheckoutController::class, 'store'])
    ->middleware('throttle:30,1')
    ->name('checkout.store');
Route::get('/objednavka/{order}/dakujeme', [CheckoutController::class, 'show'])->name('checkout.thanks');
Route::get('/kupony/{code}', [CheckoutController::class, 'coupon'])
    ->middleware('throttle:30,1')
    ->name('checkout.coupon');

// Stierací žreb
Route::get('/zreby/{ticket}', [ScratchTicketController::class, 'show'])->name('scratch.tickets.show');
Route::post('/zreby/{ticket}/policka', [ScratchTicketController::class, 'progress'])->name('scratch.tickets.progress');
Route::post('/zreby/{ticket}/odhalit', [ScratchTicketController::class, 'reveal'])->name('scratch.tickets.reveal');
