<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Question extends Model
{
    protected $fillable = [
        'live_session_id', 'asker_name', 'content',
        'answer', 'is_answered', 'is_highlighted', 'upvotes', 'upvoted_by',
    ];

    protected $casts = [
        'is_answered'    => 'boolean',
        'is_highlighted' => 'boolean',
        'upvoted_by'     => 'array',
    ];
}