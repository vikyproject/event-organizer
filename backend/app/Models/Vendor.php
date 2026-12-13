<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Vendor extends Model
{
    protected $fillable = [
        'event_id', 'name', 'category', 'contact_person',
        'phone', 'email', 'address', 'status', 'notes',
    ];

    public function event()
    {
        return $this->belongsTo(Event::class);
    }

    public function contracts()
    {
        return $this->hasMany(VendorContract::class);
    }

    public function logisticsItems()
    {
        return $this->hasMany(LogisticsItem::class);
    }
}