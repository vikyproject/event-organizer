<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VendorContract extends Model
{
    protected $fillable = [
        'vendor_id', 'title', 'total_amount', 'paid_amount',
        'due_date', 'service_date', 'payment_status',
        'document_path', 'terms',
    ];

    protected $casts = [
        'due_date'     => 'date',
        'service_date' => 'date',
    ];

    public function vendor()
    {
        return $this->belongsTo(Vendor::class);
    }

    public function getRemainingAmountAttribute()
    {
        return $this->total_amount - $this->paid_amount;
    }
}