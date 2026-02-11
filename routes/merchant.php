<?php

use Illuminate\Support\Facades\Route;
use Modules\Hotel\Http\Controllers\Merchant\HotelController;
use Modules\Hotel\Http\Controllers\Merchant\RoomTypeController;
use Modules\Hotel\Http\Controllers\Merchant\BookingController;

/*
|--------------------------------------------------------------------------
| 商户后台 API 路由 (Lartrix 二级后台)
|--------------------------------------------------------------------------
*/
Route::prefix('api/merchant/hotel')->middleware(['auth:merchant'])->group(function () {
    Route::resource('hotels', HotelController::class)->parameters(['hotels' => 'id'])->except(['create', 'edit']);
    Route::resource('room-types', RoomTypeController::class)->parameters(['room-types' => 'id'])->except(['create', 'edit']);
    Route::resource('bookings', BookingController::class)->parameters(['bookings' => 'id'])->only(['index', 'show']);
    Route::post('bookings/{id}/confirm', [BookingController::class, 'confirm']);
    Route::post('bookings/{id}/check-in', [BookingController::class, 'checkIn']);
    Route::post('bookings/{id}/check-out', [BookingController::class, 'checkOut']);
});
