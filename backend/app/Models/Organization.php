<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Organization extends Model
{   
    use Auditable;
    protected $fillable = [
        'name',
        'slug',
        'type',
        'logo',
        'description',
        'email',
        'phone',
        'address',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    // Auto generate slug dari name
    protected static function boot()
    {
        parent::boot();
        static::creating(function ($org) {
            $org->slug = Str::slug($org->name) . '-' . Str::random(5);
        });
    }

    public function events()
    {
        return $this->hasMany(Event::class);
    }
}