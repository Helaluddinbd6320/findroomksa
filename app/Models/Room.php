<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Room extends Model
{
    protected $fillable = ['flat_id', 'label', 'beds_total', 'is_occupied'];

    protected function casts(): array
    {
        return ['is_occupied' => 'boolean'];
    }

    public function flat(): BelongsTo
    {
        return $this->belongsTo(Flat::class);
    }
}