<?php

namespace App\Models;

use App\Enums\ContactRole;
use App\Support\Phone;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Concerns\LogsAuditTrail;


class FlatContact extends Model
{
    use LogsAuditTrail;
    protected $fillable = ['flat_id', 'role', 'name', 'phone', 'notes'];

    protected $hidden = ['phone', 'notes'];

    protected function casts(): array
    {
        return ['role' => ContactRole::class];
    }

    protected function phone(): Attribute
    {
        return Attribute::set(fn (?string $value) => filled($value) ? Phone::normalize($value) : null);
    }

    public function flat(): BelongsTo
    {
        return $this->belongsTo(Flat::class);
    }
}