<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class LiveSession extends Model
{
    protected $fillable = [
        'event_id', 'title', 'session_code', 'status', 'mode', 'allow_anonymous',
    ];

    protected $casts = [
        'allow_anonymous' => 'boolean',
    ];

    public function event()    { return $this->belongsTo(Event::class); }
    public function polls()    { return $this->hasMany(Poll::class); }
    public function questions(){ return $this->hasMany(Question::class); }

    public static function generateCode(): string
    {
        do {
            $code = strtoupper(Str::random(6));
        } while (self::where('session_code', $code)->exists());
        return $code;
    }
}