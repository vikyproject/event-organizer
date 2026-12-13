<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SurveyQuestion extends Model
{
    protected $fillable = ['event_id', 'question', 'type', 'options', 'required', 'order'];
    protected $casts = ['options' => 'array', 'required' => 'boolean'];

    public function event()
    {
        return $this->belongsTo(Event::class);
    }
}