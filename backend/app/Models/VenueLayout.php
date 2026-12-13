<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VenueLayout extends Model
{
    protected $fillable = [
        'event_id', 'title', 'file_path', 'file_type',
        'original_filename', 'is_published',
    ];

    protected $casts = [
        'is_published' => 'boolean',
    ];

    public function event()
    {
        return $this->belongsTo(Event::class);
    }
}