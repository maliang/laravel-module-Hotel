<?php

namespace Modules\Hotel\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RoomPrice extends Model
{
    protected $table = 'hotel_room_prices';

    protected $fillable = [
        'room_type_id',
        'date',
        'price',
        'stock',
        'price_type',
    ];

    protected $casts = [
        'date' => 'date',
        'price' => 'decimal:2',
    ];

    public function roomType(): BelongsTo
    {
        return $this->belongsTo(RoomType::class);
    }

    public function scopeForDateRange($query, \DateTimeInterface $start, \DateTimeInterface $end)
    {
        return $query->whereBetween('date', [$start->format('Y-m-d'), $end->format('Y-m-d')]);
    }

    public function scopeByPriceType($query, string $type)
    {
        return $query->where('price_type', $type);
    }
}
