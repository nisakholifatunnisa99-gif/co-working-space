<?php

use App\Http\Controllers\Api\MidtransWebhookController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('/webhooks/midtrans', MidtransWebhookController::class)
        ->name('api.webhooks.midtrans');
});
