<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FsrAttachment extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['reviewed_at' => 'datetime'];

    public function visit(): BelongsTo { return $this->belongsTo(ServiceVisit::class, 'service_visit_id'); }
    public function ticket(): BelongsTo { return $this->belongsTo(ServiceTicket::class, 'service_ticket_id'); }
    public function engineer(): BelongsTo { return $this->belongsTo(Engineer::class); }
    public function reviewer(): BelongsTo { return $this->belongsTo(User::class, 'reviewed_by'); }

    public function isImage(): bool { return str_starts_with((string) $this->mime, 'image/'); }
}
