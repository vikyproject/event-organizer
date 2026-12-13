<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FormSubmission extends Model
{
    protected $fillable = [
        'event_form_id', 'data', 'qr_code',
        'status', 'submitted_name', 'submitted_email', 'verified_at',
    ];

    protected $casts = [
        'data'        => 'array',
        'verified_at' => 'datetime',
    ];

    public function form()
    {
        return $this->belongsTo(EventForm::class, 'event_form_id');
    }
}