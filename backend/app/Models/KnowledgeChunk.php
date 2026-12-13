<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KnowledgeChunk extends Model
{
    protected $fillable = [
        'source_type', 'source_id', 'event_id',
        'content', 'embedding', 'metadata',
    ];

    protected $casts = [
        'embedding' => 'array',
        'metadata'  => 'array',
    ];

    public function event()
    {
        return $this->belongsTo(Event::class);
    }
}