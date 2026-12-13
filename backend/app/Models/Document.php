<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Document extends Model
{
   protected $fillable = [
        'event_id',
        'form_submission_id',
        'form_title',
        'title',
        'category',
        'content',
        'generated_by',
        'file_path',
        'file_type',
        'original_filename',
    ];

    public function event()
    {
        return $this->belongsTo(Event::class);
    }
}