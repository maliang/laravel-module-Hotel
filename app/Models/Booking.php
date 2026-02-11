<?php

namespace Modules\Hotel\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Booking extends Model
{
    use SoftDeletes;

    protected $table = 'hotel_bookings';

    protected $fillable = [
        'booking_no',
        'order_id',
        'user_id',
        'hotel_id',
        'room_type_id',
        'check_in_date',
        'check_out_date',
        'nights',
        'room_count',
        'guest_count',
        'guest_name',
        'guest_phone',
        'guest_id_card',
        'room_price',
        'total_amount',
        'remark',
        'status',
        'confirmed_at',
        'checked_in_at',
        'checked_out_at',
        'cancelled_at',
        'cancel_reason',
    ];

    protected $casts = [
        'check_in_date' => 'date',
        'check_out_date' => 'date',
        'room_price' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'confirmed_at' => 'datetime',
        'checked_in_at' => 'datetime',
        'checked_out_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function hotel(): BelongsTo
    {
        return $this->belongsTo(Hotel::class);
    }

    public function roomType(): BelongsTo
    {
        return $this->belongsTo(RoomType::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(config('auth.providers.members.model', 'App\\Models\\User'), 'user_id');
    }

    public function scopeByUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function scopeByHotel($query, int $hotelId)
    {
        return $query->where('hotel_id', $hotelId);
    }

    public function scopeByStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeConfirmed($query)
    {
        return $query->where('status', 'confirmed');
    }

    public function scopeCheckedIn($query)
    {
        return $query->where('status', 'checked_in');
    }

    public function scopeCheckedOut($query)
    {
        return $query->where('status', 'checked_out');
    }

    public function scopeCancelled($query)
    {
        return $query->where('status', 'cancelled');
    }

    public static function generateBookingNo(): string
    {
        return 'HB' . date('YmdHis') . str_pad(mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
    }

    public function confirm(): bool
    {
        if ($this->status !== 'pending') {
            return false;
        }

        return $this->update([
            'status' => 'confirmed',
            'confirmed_at' => now(),
        ]);
    }

    public function checkIn(): bool
    {
        if ($this->status !== 'confirmed') {
            return false;
        }

        return $this->update([
            'status' => 'checked_in',
            'checked_in_at' => now(),
        ]);
    }

    public function checkOut(): bool
    {
        if ($this->status !== 'checked_in') {
            return false;
        }

        return $this->update([
            'status' => 'checked_out',
            'checked_out_at' => now(),
        ]);
    }

    public function cancel(string $reason = ''): bool
    {
        if (in_array($this->status, ['checked_in', 'checked_out', 'cancelled'])) {
            return false;
        }

        return $this->update([
            'status' => 'cancelled',
            'cancelled_at' => now(),
            'cancel_reason' => $reason,
        ]);
    }

    public function canCancel(): bool
    {
        return in_array($this->status, ['pending', 'confirmed']);
    }

    public function canCheckIn(): bool
    {
        return $this->status === 'confirmed' && $this->check_in_date->isToday();
    }
}
