<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TaskTemplate extends Model
{
    protected $fillable = [
        'title', 'description', 'category',
        'difficulty', 'points', 'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function committeeTasks()
    {
        return $this->hasMany(CommitteeTask::class);
    }
}