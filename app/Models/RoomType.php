<?php

namespace Modules\Hotel\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RoomType extends Model
{
    use SoftDeletes;

    protected $table = 'hotel_room_types';

    protected $fillable = [
        'hotel_id',
        'name',
        'slug',
        'description',
        'cover',
        'images',
        'bed_type',
        'bed_count',
        'area',
        'floor',
        'max_guests',
        'facilities',
        'base_price',
        'stock',
        'breakfast_included',
        'is_active',
        'sort',
    ];

    protected $casts = [
        'images' => 'array',
        'facilities' => 'array',
        'base_price' => 'decimal:2',
        'breakfast_included' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function hotel(): BelongsTo
    {
        return $this->belongsTo(Hotel::class);
    }

    public function prices(): HasMany
    {
        return $this->hasMany(RoomPrice::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort')->orderBy('id');
    }

    public function getPriceForDate(\DateTimeInterface $date): float
    {
        $price = $this->prices()
            ->where('date', $date->format('Y-m-d'))
            ->first();

        return $price ? (float) $price->price : (float) $this->base_price;
    }

    public function getStockForDate(\DateTimeInterface $date): int
    {
        $price = $this->prices()
            ->where('date', $date->format('Y-m-d'))
            ->first();

        return $price ? $price->stock : $this->stock;
    }

    public function checkAvailability(\DateTimeInterface $checkIn, \DateTimeInterface $checkOut, int $roomCount = 1): bool
    {
        $current = clone $checkIn;
        while ($current < $checkOut) {
            if ($this->getStockForDate($current) < $roomCount) {
                return false;
            }
            $current->modify('+1 day');
        }
        return true;
    }

    public function calculateTotalPrice(\DateTimeInterface $checkIn, \DateTimeInterface $checkOut, int $roomCount = 1): float
    {
        $total = 0;
        $current = clone $checkIn;
        while ($current < $checkOut) {
            $total += $this->getPriceForDate($current) * $roomCount;
            $current->modify('+1 day');
        }
        return $total;
    }
}
