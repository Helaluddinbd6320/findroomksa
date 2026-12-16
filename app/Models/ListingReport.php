<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ListingReport extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['listing_id', 'reason', 'note', 'ip_hash'];

    protected $hidden = ['ip_hash'];

    protected function casts(): array
    {
        return ['handled_at' => 'datetime'];
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }
}