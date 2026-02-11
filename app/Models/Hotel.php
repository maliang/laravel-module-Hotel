<?php

namespace Modules\Hotel\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Hotel extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'merchant_id',
        'name',
        'slug',
        'star_rating',
        'description',
        'cover',
        'images',
        'province',
        'city',
        'district',
        'address',
        'latitude',
        'longitude',
        'phone',
        'check_in_time',
        'check_out_time',
        'facilities',
        'policies',
        'min_price',
        'room_count',
        'order_count',
        'rating',
        'review_count',
        'sort',
        'is_active',
        'is_recommend',
    ];

    protected $casts = [
        'images' => 'array',
        'facilities' => 'array',
        'policies' => 'array',
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
        'min_price' => 'decimal:2',
        'rating' => 'decimal:2',
        'is_active' => 'boolean',
        'is_recommend' => 'boolean',
    ];

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(config('hotel.models.merchant', \Modules\Commerce\Models\Merchant::class), 'merchant_id');
    }

    public function roomTypes(): HasMany
    {
        return $this->hasMany(RoomType::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeRecommend($query)
    {
        return $query->where('is_recommend', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort')->orderBy('id', 'desc');
    }

    public function scopeByCity($query, string $city)
    {
        return $query->where('city', $city);
    }

    public function scopePlatform($query)
    {
        return $query->whereNull('merchant_id');
    }

    public function scopeByMerchant($query, int $merchantId)
    {
        return $query->where('merchant_id', $merchantId);
    }

    public function getFullAddressAttribute(): string
    {
        return $this->province . $this->city . $this->district . $this->address;
    }

    public function updateMinPrice(): void
    {
        $minPrice = $this->roomTypes()->where('is_active', true)->min('base_price');
        $this->update(['min_price' => $minPrice ?? 0]);
    }

    public function updateRoomCount(): void
    {
        $count = $this->roomTypes()->where('is_active', true)->count();
        $this->update(['room_count' => $count]);
    }
}
