<?php

namespace App\Models;

use App\Support\Phone;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class Broker extends Model
{
    protected $fillable = ['name', 'phone', 'license_no', 'notes', 'is_active'];

    protected $hidden = ['phone', 'notes'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    protected function phone(): Attribute
    {
        return Attribute::set(fn (?string $value) => filled($value) ? Phone::normalize($value) : null);
    }
}