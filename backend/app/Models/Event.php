<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use App\Models\Organization;
use App\Models\Committee;
use App\Models\Participant;
use App\Traits\Auditable;

class Event extends Model
{
    use Auditable;
    protected $fillable = [
        'organization_id',
        'name',
        'slug',
        'theme',
        'description',
        'category',
        'location',
        'start_date',
        'end_date',
        'quota',
        'target_participants',
        'logo',
        'banner',
        'status',
    ];

    protected $casts = [
        'start_date' => 'datetime',
        'end_date' => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();
        static::creating(function ($event) {
            $event->slug = Str::slug($event->name) . '-' . Str::random(5);
        });
    }

    public function organization()
    {
        return $this->belongsTo(Organization::class);
    }

    public function committees()
    {
        return $this->hasMany(Committee::class);
    }

    public function participants()
    {
        return $this->hasMany(Participant::class);
    }
}