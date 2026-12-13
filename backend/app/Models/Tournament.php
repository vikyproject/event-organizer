<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tournament extends Model
{
    protected $fillable = [
        'event_id', 'name', 'game', 'format',
        'max_teams', 'team_size', 'prize_pool',
        'description', 'rules', 'status',
    ];

    protected $casts = [
        'prize_pool' => 'decimal:2',
    ];

    public function event()
    {
        return $this->belongsTo(Event::class);
    }

    public function teams()
    {
        return $this->hasMany(Team::class);
    }

    public function matches()
    {
        return $this->hasMany(TournamentMatch::class);
    }
}