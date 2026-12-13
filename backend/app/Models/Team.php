<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Team extends Model
{
    protected $fillable = [
        'tournament_id', 'name', 'logo',
        'contact_person', 'contact_phone',
        'seed', 'status',
    ];

    public function tournament()
    {
        return $this->belongsTo(Tournament::class);
    }

    public function matchesAsTeamA()
    {
        return $this->hasMany(TournamentMatch::class, 'team_a_id');
    }

    public function matchesAsTeamB()
    {
        return $this->hasMany(TournamentMatch::class, 'team_b_id');
    }
}