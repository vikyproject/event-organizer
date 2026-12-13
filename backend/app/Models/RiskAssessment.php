<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RiskAssessment extends Model
{
    protected $fillable = [
        'event_id', 'content', 'risk_factors', 'risk_level',
    ];

    protected $casts = [
        'risk_factors' => 'array',
    ];

    public function event()
    {
        return $this->belongsTo(Event::class);
    }
}