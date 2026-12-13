<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PerformanceScore extends Model
{
    protected $fillable = [
        'committee_id', 'attendance_score', 'task_score',
        'responsiveness_score', 'total_score', 'badge', 'notes',
    ];

    public function committee()
    {
        return $this->belongsTo(Committee::class);
    }
}