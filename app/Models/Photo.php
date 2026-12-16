<?php

namespace App\Models;

use App\Enums\PhotoCategory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

class Photo extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['original_path'];

    protected function casts(): array
    {
        return ['category' => PhotoCategory::class];
    }

    protected static function booted(): void
    {
        // Exactly one of flat_id / listing_id must be set.
        static::saving(function (Photo $photo) {
            if (($photo->flat_id === null) === ($photo->listing_id === null)) {
                throw new InvalidArgumentException('A photo must belong to exactly one of flat or listing.');
            }
        });

        static::deleted(function (Photo $photo) {
            Storage::disk('public')->delete(array_filter([$photo->path, $photo->thumb_path]));
            Storage::disk('local')->delete($photo->original_path);
        });
    }

    public function flat(): BelongsTo
    {
        return $this->belongsTo(Flat::class);
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }
}