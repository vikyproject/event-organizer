<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Sponsor extends Model
{
    protected $fillable = [
        'event_id',
        'company_name',
        'contact_person',
        'email',
        'phone',
        'package',
        'amount',
        'status',
        'logo',
    ];

    public function event()
    {
        return $this->belongsTo(Event::class);
    }
}