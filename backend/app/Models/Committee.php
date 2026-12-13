<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;


class Committee extends Model
{
    use Auditable;
    protected $fillable = [
        'event_id',
        'user_id',
        'name',
        'email',
        'phone',
        'division',
        'position',
        'tasks',
    ];

    public function event()
    {
        return $this->belongsTo(Event::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Tambahkan dua relasi ini
    public function committeeTasks()
    {
        return $this->hasMany(CommitteeTask::class);
    }

    public function performanceScore()
    {
        return $this->hasOne(PerformanceScore::class);
    }
}