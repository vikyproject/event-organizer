<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;

class SponsorshipProspect extends Model
{   
    use Auditable;
    protected $fillable = [
        'event_id', 'company_name', 'industry', 'contact_person',
        'contact_email', 'contact_phone', 'notes', 'package',
        'offered_amount', 'status', 'acceptance_score', 'ai_analysis',
    ];

    protected $casts = [
        'offered_amount' => 'decimal:2',
    ];

    public function event()
    {
        return $this->belongsTo(Event::class);
    }
}