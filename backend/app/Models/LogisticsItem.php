<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LogisticsItem extends Model
{
    protected $fillable = [
        'event_id', 'vendor_id', 'item_name', 'source', 'quantity',
        'rental_cost', 'pickup_date', 'return_due_date', 'returned_at',
        'condition_out', 'condition_return', 'status', 'notes',
    ];

    protected $casts = [
        'pickup_date'     => 'date',
        'return_due_date' => 'date',
        'returned_at'     => 'date',
    ];

    public function event()
    {
        return $this->belongsTo(Event::class);
    }

    public function vendor()
    {
        return $this->belongsTo(Vendor::class);
    }
}