<?php

namespace Modules\Hotel\Adapters;

use Modules\Commerce\Contracts\Purchasable;
use Modules\Hotel\Models\RoomType;

class RoomTypePurchasableAdapter implements Purchasable
{
    public function __construct(
        protected RoomType $roomType,
        protected \DateTimeInterface $checkIn,
        protected \DateTimeInterface $checkOut,
        protected int $roomCount = 1
    ) {}

    public function getPurchasableId(): int
    {
        return $this->roomType->id;
    }

    public function getPurchasableType(): string
    {
        return 'hotel_room';
    }

    public function getPurchasableName(): string
    {
        return $this->roomType->hotel->name . ' - ' . $this->roomType->name;
    }

    public function getPurchasablePrice(): float
    {
        return $this->roomType->calculateTotalPrice($this->checkIn, $this->checkOut, $this->roomCount);
    }

    public function getPurchasableImage(): ?string
    {
        return $this->roomType->cover ?? $this->roomType->hotel->cover;
    }

    public function getPurchasableAttributes(): array
    {
        $nights = $this->checkIn->diff($this->checkOut)->days;

        return [
            'hotel_id' => $this->roomType->hotel_id,
            'hotel_name' => $this->roomType->hotel->name,
            'room_type_id' => $this->roomType->id,
            'room_type_name' => $this->roomType->name,
            'check_in_date' => $this->checkIn->format('Y-m-d'),
            'check_out_date' => $this->checkOut->format('Y-m-d'),
            'nights' => $nights,
            'room_count' => $this->roomCount,
            'bed_type' => $this->roomType->bed_type,
            'breakfast_included' => $this->roomType->breakfast_included,
        ];
    }

    public function checkPurchasable(int $quantity = 1): bool
    {
        return $this->roomType->is_active
            && $this->roomType->hotel->is_active
            && $this->roomType->checkAvailability($this->checkIn, $this->checkOut, $quantity);
    }

    public function getMerchantId(): ?int
    {
        return $this->roomType->hotel->merchant_id;
    }

    public function getBusinessType(): string
    {
        return 'hotel';
    }

    public function getRoomType(): RoomType
    {
        return $this->roomType;
    }

    public function getCheckIn(): \DateTimeInterface
    {
        return $this->checkIn;
    }

    public function getCheckOut(): \DateTimeInterface
    {
        return $this->checkOut;
    }

    public function getRoomCount(): int
    {
        return $this->roomCount;
    }
}
