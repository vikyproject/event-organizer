<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;

class CommitteeTask extends Model
{
    use Auditable;
    protected $fillable = [
        'committee_id', 'task_template_id', 'title', 'description',
        'deadline', 'status', 'completed_at', 'rating', 'points_earned',
    ];            

    protected $casts = [
        'deadline'     => 'date',
        'completed_at' => 'datetime',
    ];

    public function committee()
    {
        return $this->belongsTo(Committee::class);
    }
    public function template()
    {
        return $this->belongsTo(TaskTemplate::class, 'task_template_id');
    }
}