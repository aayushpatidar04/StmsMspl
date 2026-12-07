<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VisitParticipant extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    public function engineer(): BelongsTo { return $this->belongsTo(Engineer::class); }
    public function visit(): BelongsTo { return $this->belongsTo(ServiceVisit::class, 'service_visit_id'); }
}
