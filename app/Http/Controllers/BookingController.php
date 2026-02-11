<?php

namespace Modules\Hotel\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Modules\Hotel\Models\Hotel;
use Modules\Hotel\Models\RoomType;
use Modules\Hotel\Models\Booking;
use Modules\Hotel\Adapters\RoomTypePurchasableAdapter;
use Modules\Commerce\Services\OrderService;

class BookingController extends Controller
{
    public function create(Request $request)
    {
        $request->validate([
            'hotel_id' => 'required|exists:hotels,id',
            'room_type_id' => 'required|exists:hotel_room_types,id',
            'check_in' => 'required|date|after_or_equal:today',
            'check_out' => 'required|date|after:check_in',
            'room_count' => 'integer|min:1',
        ]);

        $hotel = Hotel::active()->findOrFail($request->input('hotel_id'));
        $roomType = $hotel->roomTypes()->active()->findOrFail($request->input('room_type_id'));

        $checkIn = new \DateTime($request->input('check_in'));
        $checkOut = new \DateTime($request->input('check_out'));
        $roomCount = $request->input('room_count', 1);

        // 检查可用性
        if (!$roomType->checkAvailability($checkIn, $checkOut, $roomCount)) {
            return back()->withErrors(['room_type_id' => '所选日期房间不足']);
        }

        $totalPrice = $roomType->calculateTotalPrice($checkIn, $checkOut, $roomCount);
        $nights = $checkIn->diff($checkOut)->days;

        return view('hotel::booking.create', compact(
            'hotel', 'roomType', 'checkIn', 'checkOut', 'roomCount', 'totalPrice', 'nights'
        ));
    }

    public function store(Request $request)
    {
        $request->validate([
            'hotel_id' => 'required|exists:hotels,id',
            'room_type_id' => 'required|exists:hotel_room_types,id',
            'check_in' => 'required|date|after_or_equal:today',
            'check_out' => 'required|date|after:check_in',
            'room_count' => 'integer|min:1',
            'guest_count' => 'integer|min:1',
            'guest_name' => 'required|string|max:100',
            'guest_phone' => 'required|string|max:50',
            'guest_id_card' => 'nullable|string|max:50',
            'remark' => 'nullable|string|max:500',
        ]);

        $hotel = Hotel::active()->findOrFail($request->input('hotel_id'));
        $roomType = $hotel->roomTypes()->active()->findOrFail($request->input('room_type_id'));

        $checkIn = new \DateTime($request->input('check_in'));
        $checkOut = new \DateTime($request->input('check_out'));
        $roomCount = $request->input('room_count', 1);

        // 再次检查可用性
        if (!$roomType->checkAvailability($checkIn, $checkOut, $roomCount)) {
            return back()->withErrors(['room_type_id' => '所选日期房间不足'])->withInput();
        }

        $totalPrice = $roomType->calculateTotalPrice($checkIn, $checkOut, $roomCount);
        $nights = $checkIn->diff($checkOut)->days;

        // 创建预订
        $booking = Booking::create([
            'booking_no' => Booking::generateBookingNo(),
            'user_id' => Auth::guard('member')->id(),
            'hotel_id' => $hotel->id,
            'room_type_id' => $roomType->id,
            'check_in_date' => $checkIn->format('Y-m-d'),
            'check_out_date' => $checkOut->format('Y-m-d'),
            'nights' => $nights,
            'room_count' => $roomCount,
            'guest_count' => $request->input('guest_count', 1),
            'guest_name' => $request->input('guest_name'),
            'guest_phone' => $request->input('guest_phone'),
            'guest_id_card' => $request->input('guest_id_card'),
            'room_price' => $roomType->base_price,
            'total_amount' => $totalPrice,
            'remark' => $request->input('remark'),
            'status' => 'pending',
        ]);

        // 如果集成了 Commerce 模块，可以创建订单
        if (class_exists(OrderService::class)) {
            $adapter = new RoomTypePurchasableAdapter($roomType, $checkIn, $checkOut, $roomCount);
            // 可以通过 OrderService 创建订单
        }

        return redirect()->route('hotel.booking.show', $booking->booking_no)
            ->with('success', '预订成功，请等待确认');
    }

    public function show(string $bookingNo)
    {
        $booking = Booking::where('booking_no', $bookingNo)
            ->where('user_id', Auth::guard('member')->id())
            ->with(['hotel', 'roomType'])
            ->firstOrFail();

        return view('hotel::booking.show', compact('booking'));
    }

    public function cancel(Request $request, string $bookingNo)
    {
        $booking = Booking::where('booking_no', $bookingNo)
            ->where('user_id', Auth::guard('member')->id())
            ->firstOrFail();

        if (!$booking->canCancel()) {
            return back()->withErrors(['booking' => '当前状态不允许取消']);
        }

        $booking->cancel($request->input('reason', '用户取消'));

        return back()->with('success', '预订已取消');
    }
}
