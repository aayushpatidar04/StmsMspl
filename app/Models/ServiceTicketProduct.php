<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceTicketProduct extends Model
{
    protected $guarded = ['id'];

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(ServiceTicket::class, 'service_ticket_id');
    }

    public function summary(): string
    {
        return trim(implode(' ', array_filter([
            $this->product_make,
            $this->product_model,
            $this->product_capacity,
        ])));
    }
}
