<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VenueElement extends Model
{
    protected $fillable = [
        'venue_map_id', 'type', 'label', 'pos_x', 'pos_y',
        'width', 'height', 'rotation', 'color',
        'participant_id', 'team_id', 'meta',
    ];

    protected $casts = [
        'meta' => 'array',
    ];

    public function venueMap()
    {
        return $this->belongsTo(VenueMap::class);
    }

    public function participant()
    {
        return $this->belongsTo(Participant::class);
    }

    public function team()
    {
        return $this->belongsTo(Team::class);
    }
}