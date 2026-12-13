<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FormField extends Model
{
    protected $fillable = [
        'event_form_id', 'label', 'field_key', 'type',
        'options', 'required', 'placeholder', 'helper_text', 'order',
    ];

    protected $casts = [
        'options'  => 'array',
        'required' => 'boolean',
    ];

    public function form()
    {
        return $this->belongsTo(EventForm::class, 'event_form_id');
    }
}