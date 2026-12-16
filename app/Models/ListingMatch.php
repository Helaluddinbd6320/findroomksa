<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Concerns\LogsAuditTrail;


class ListingMatch extends Model
{
    use LogsAuditTrail;
    protected $table = 'matches';

    protected $fillable = ['request_id', 'listing_id', 'score', 'level', 'reason', 'sent_at', 'sent_by'];

    protected function casts(): array
    {
        return ['score' => 'integer', 'sent_at' => 'datetime'];
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(RoomRequest::class, 'request_id');
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by');
    }
}