<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CertificateTemplate extends Model
{
    protected $fillable = [
        'event_id', 'type', 'title', 'body_text',
        'signer_name', 'signer_position', 'background_color',
        'accent_color', 'logo_path', 'signature_path',
        'custom_design_path', 'text_positions', 'elements',
    ];

    protected $casts = [
        'text_positions' => 'array',
        'elements'       => 'array',
    ];

    public function event()
    {
        return $this->belongsTo(Event::class);
    }

    public function certificates()
    {
        return $this->hasMany(Certificate::class);
    }
}