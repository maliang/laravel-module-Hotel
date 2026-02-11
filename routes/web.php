<?php

use Illuminate\Support\Facades\Route;
use Modules\Hotel\Http\Controllers\HotelController;
use Modules\Hotel\Http\Controllers\RoomTypeController;
use Modules\Hotel\Http\Controllers\BookingController;

$path = config('hotel.path', '/hotel');

Route::prefix($path)->group(function () {
    // 公开路由
    Route::get('/', [HotelController::class, 'index'])->name('hotel.index');
    Route::get('/list', [HotelController::class, 'list'])->name('hotel.list');
    Route::get('/{slug}', [HotelController::class, 'show'])->name('hotel.show');
    Route::get('/{slug}/rooms', [RoomTypeController::class, 'index'])->name('hotel.rooms');
    Route::get('/{slug}/rooms/{roomSlug}', [RoomTypeController::class, 'show'])->name('hotel.rooms.show');

    // 需要登录的路由
    Route::middleware(['auth:member'])->group(function () {
        // 预订
        Route::get('/booking/create', [BookingController::class, 'create'])->name('hotel.booking.create');
        Route::post('/booking', [BookingController::class, 'store'])->name('hotel.booking.store');
        Route::get('/booking/{bookingNo}', [BookingController::class, 'show'])->name('hotel.booking.show');
        Route::post('/booking/{bookingNo}/cancel', [BookingController::class, 'cancel'])->name('hotel.booking.cancel');
    });
});
