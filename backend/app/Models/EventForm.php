<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;

class EventForm extends Model
{
    use Auditable;
    protected $fillable = [
        'event_id', 'title', 'description', 'type',
        'is_active', 'generate_qr', 'quota', 'closes_at',
    ];

    protected $casts = [
        'is_active'   => 'boolean',
        'generate_qr' => 'boolean',
        'closes_at'   => 'datetime',
    ];

    public function event()
    {
        return $this->belongsTo(Event::class);
    }

    public function fields()
    {
        return $this->hasMany(FormField::class)->orderBy('order');
    }

    public function submissions()
    {
        return $this->hasMany(FormSubmission::class);
    }
}