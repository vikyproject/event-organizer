<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VenueMap extends Model
{
    protected $fillable = [
        'event_id', 'name', 'template', 'background_image',
        'canvas_width', 'canvas_height', 'is_published',
    ];

    protected $casts = [
        'is_published' => 'boolean',
    ];

    public function event()
    {
        return $this->belongsTo(Event::class);
    }

    public function elements()
    {
        return $this->hasMany(VenueElement::class);
    }
}