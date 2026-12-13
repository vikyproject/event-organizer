<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Participant extends Model
{
    protected $fillable = [
        'event_id',
        'user_id',
        'name',
        'email',
        'phone',
        'institution',
        'qr_code',
        'status',
        'checked_in_at',
        'referred_by',
        'referral_code',
    ];

    protected $casts = [
        'checked_in_at' => 'datetime',
    ];

    public function event()
    {
        return $this->belongsTo(Event::class);
    }
    public function points()
    {
        return $this->hasMany(ParticipantPoint::class);
    }

    public function badges()
    {
        return $this->hasMany(ParticipantBadge::class);
    }

    public function referredBy()
    {
        return $this->belongsTo(Participant::class, 'referred_by');
    }

    public function referrals()
    {
        return $this->hasMany(Participant::class, 'referred_by');
    }
}
