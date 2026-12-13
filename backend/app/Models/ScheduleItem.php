<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ScheduleItem extends Model
{
    protected $fillable = [
        'event_id', 'title', 'description', 'type',
        'start_at', 'end_at', 'location', 'pic', 'color', 'all_day',
    ];

    protected $casts = [
        'start_at' => 'datetime',
        'end_at'   => 'datetime',
        'all_day'  => 'boolean',
    ];

    public function event()
    {
        return $this->belongsTo(Event::class);
    }
}