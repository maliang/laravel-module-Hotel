<?php

namespace Modules\Hotel\Services;

use Modules\Commerce\Contracts\Fulfillable;
use Modules\Commerce\Models\Order;
use Modules\Commerce\Models\OrderItem;
use Modules\Hotel\Models\Booking;
use Modules\Hotel\Models\RoomType;
use Modules\Hotel\Models\RoomPrice;

class HotelFulfillment implements Fulfillable
{
    public function fulfill(Order $order): bool
    {
        foreach ($order->items as $item) {
            if ($item->item_type !== 'hotel_room') {
                continue;
            }

            $this->createBooking($order, $item);
            $this->deductStock($item);
        }

        return true;
    }

    public function cancel(Order $order): bool
    {
        foreach ($order->items as $item) {
            if ($item->item_type !== 'hotel_room') {
                continue;
            }

            $this->cancelBooking($order, $item);
            $this->restoreStock($item);
        }

        return true;
    }

    public function refund(Order $order, float $amount): bool
    {
        // 退款逻辑由 Payment 模块处理
        return true;
    }

    public function getStatus(Order $order): string
    {
        $booking = Booking::where('order_id', $order->id)->first();

        if (!$booking) {
            return 'unknown';
        }

        return $booking->status;
    }

    protected function createBooking(Order $order, OrderItem $item): Booking
    {
        $attributes = $item->attributes ?? [];

        return Booking::create([
            'booking_no' => Booking::generateBookingNo(),
            'order_id' => $order->id,
            'user_id' => $order->user_id,
            'hotel_id' => $attributes['hotel_id'],
            'room_type_id' => $attributes['room_type_id'],
            'check_in_date' => $attributes['check_in_date'],
            'check_out_date' => $attributes['check_out_date'],
            'nights' => $attributes['nights'],
            'room_count' => $attributes['room_count'] ?? 1,
            'guest_count' => $attributes['guest_count'] ?? 1,
            'guest_name' => $order->contact_name ?? '',
            'guest_phone' => $order->contact_phone ?? '',
            'room_price' => $item->price,
            'total_amount' => $item->total,
            'status' => 'confirmed',
            'confirmed_at' => now(),
        ]);
    }

    protected function cancelBooking(Order $order, OrderItem $item): void
    {
        Booking::where('order_id', $order->id)
            ->where('room_type_id', $item->item_id)
            ->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
                'cancel_reason' => '订单取消',
            ]);
    }

    protected function deductStock(OrderItem $item): void
    {
        $attributes = $item->attributes ?? [];
        $roomTypeId = $attributes['room_type_id'] ?? $item->item_id;
        $checkIn = new \DateTime($attributes['check_in_date']);
        $checkOut = new \DateTime($attributes['check_out_date']);
        $roomCount = $attributes['room_count'] ?? 1;

        $current = clone $checkIn;
        while ($current < $checkOut) {
            RoomPrice::where('room_type_id', $roomTypeId)
                ->where('date', $current->format('Y-m-d'))
                ->decrement('stock', $roomCount);

            $current->modify('+1 day');
        }
    }

    protected function restoreStock(OrderItem $item): void
    {
        $attributes = $item->attributes ?? [];
        $roomTypeId = $attributes['room_type_id'] ?? $item->item_id;
        $checkIn = new \DateTime($attributes['check_in_date']);
        $checkOut = new \DateTime($attributes['check_out_date']);
        $roomCount = $attributes['room_count'] ?? 1;

        $current = clone $checkIn;
        while ($current < $checkOut) {
            RoomPrice::where('room_type_id', $roomTypeId)
                ->where('date', $current->format('Y-m-d'))
                ->increment('stock', $roomCount);

            $current->modify('+1 day');
        }
    }
}
