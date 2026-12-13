<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Certificate extends Model
{
    protected $fillable = [
        'event_id', 'certificate_template_id', 'recipient_type',
        'recipient_id', 'recipient_name', 'certificate_number',
        'verification_code', 'file_path', 'generated_at',
    ];

    protected $casts = [
        'generated_at' => 'datetime',
    ];

    public function event()
    {
        return $this->belongsTo(Event::class);
    }

    public function template()
    {
        return $this->belongsTo(CertificateTemplate::class, 'certificate_template_id');
    }
}