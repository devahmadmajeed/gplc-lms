<?php

use App\Http\Controllers\Api\V1\EnquiryController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware(['enquiry.api', 'throttle:30,1'])->group(function (): void {
    Route::post('/enquiries', [EnquiryController::class, 'store'])->name('api.v1.enquiries.store');
});
