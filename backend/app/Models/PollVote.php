<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PollVote extends Model
{
    protected $fillable = [
        'poll_id', 'voter_name', 'voter_identifier', 'selected_options',
    ];

    protected $casts = [
        'selected_options' => 'array',
    ];
}