<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Ticket extends Model
{
    use HasFactory;

    protected $fillable = [
        'type',
        'price',
        'quantity',
        'event_id',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'quantity' => 'integer',
    ];

    // Relationships
    public function event()
    {
        return $this->belongsTo(Event::class);
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    // Helper methods
    public function availableQuantity(): int
    {
        $bookedQuantity = $this->bookings()
            ->whereIn('status', ['pending', 'confirmed'])
            ->sum('quantity');
        
        return max(0, $this->quantity - $bookedQuantity);
    }

    public function hasAvailableTickets(int $requestedQuantity): bool
    {
        return $this->availableQuantity() >= $requestedQuantity;
    }
}