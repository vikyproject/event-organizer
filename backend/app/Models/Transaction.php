<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{   
    use Auditable;
    protected $fillable = [
        'event_id',
        'title',
        'description',
        'type',
        'category',
        'amount',
        'date',
        'status',
        'proof',
    ];

    protected $casts = [
        'date'   => 'date',
        'amount' => 'decimal:2',
    ];

    public function event()
    {
        return $this->belongsTo(Event::class);
    }
}