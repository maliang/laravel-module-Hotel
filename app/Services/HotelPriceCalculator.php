<?php

namespace Modules\Hotel\Services;

use Modules\Commerce\Contracts\PriceCalculator;
use Modules\Commerce\Models\Cart;

class HotelPriceCalculator implements PriceCalculator
{
    public function calculateItemPrice(Cart $cartItem): float
    {
        $attributes = $cartItem->attributes ?? [];

        if (isset($attributes['calculated_price'])) {
            return (float) $attributes['calculated_price'];
        }

        return (float) $cartItem->price * ($attributes['room_count'] ?? 1);
    }

    public function calculateSubtotal(array $cartItems): float
    {
        $subtotal = 0;
        foreach ($cartItems as $item) {
            $subtotal += $this->calculateItemPrice($item);
        }
        return $subtotal;
    }

    public function calculateDiscount(array $cartItems, ?string $couponCode = null): float
    {
        // 酒店优惠券逻辑
        return 0;
    }

    public function calculateShipping(array $cartItems, ?array $address = null): float
    {
        // 酒店无需运费
        return 0;
    }

    public function calculateTax(array $cartItems): float
    {
        // 酒店税费（如需要）
        return 0;
    }

    public function calculateTotal(array $cartItems, ?string $couponCode = null, ?array $address = null): float
    {
        $subtotal = $this->calculateSubtotal($cartItems);
        $discount = $this->calculateDiscount($cartItems, $couponCode);
        $tax = $this->calculateTax($cartItems);

        return max(0, $subtotal - $discount + $tax);
    }
}
