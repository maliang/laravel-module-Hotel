<?php

use Illuminate\Support\Facades\Route;
use Modules\Hotel\Http\Controllers\Admin\HotelController;
use Modules\Hotel\Http\Controllers\Admin\RoomTypeController;
use Modules\Hotel\Http\Controllers\Admin\BookingController;

/*
|--------------------------------------------------------------------------
| 后台管理 API 路由
|--------------------------------------------------------------------------
*/
Route::prefix('api/admin/hotel')->middleware(['auth:admin', \Lartrix\Middleware\Authenticate::class])->group(function () {
    Route::resource('hotels', HotelController::class)->parameters(['hotels' => 'id'])->except(['create', 'edit']);
    Route::resource('room-types', RoomTypeController::class)->parameters(['room-types' => 'id'])->except(['create', 'edit']);
    Route::resource('bookings', BookingController::class)->parameters(['bookings' => 'id'])->only(['index', 'show']);
    Route::post('bookings/{id}/confirm', [BookingController::class, 'confirm']);
    Route::post('bookings/{id}/check-in', [BookingController::class, 'checkIn']);
    Route::post('bookings/{id}/check-out', [BookingController::class, 'checkOut']);
});
