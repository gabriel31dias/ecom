<?php

use Illuminate\Support\Facades\Route;
use Plugin\MercadoPago\Controllers\MercadoPagoController;

Route::post('/mercado-pago/create-pix', [MercadoPagoController::class, 'createPix'])->name('mercado_pago_create_pix');
Route::get('/checkout/order-status', [MercadoPagoController::class, 'orderStatus'])->name('mercado_pago_order_status');
Route::post('/callback/mercado-pago', [MercadoPagoController::class, 'callback'])->name('mercado_pago_callback')->withoutMiddleware([\App\Http\Middleware\VerifyCsrfToken::class]);
