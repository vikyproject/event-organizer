<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SurveyResponse extends Model
{
    protected $fillable = [
        'event_id', 'respondent_name', 'respondent_email',
        'answers', 'overall_rating', 'sentiment', 'sentiment_score',
    ];

    protected $casts = ['answers' => 'array'];

    public function event()
    {
        return $this->belongsTo(Event::class);
    }
}