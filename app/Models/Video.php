<?php

namespace App\Models;

use App\Enums\VideoProvider;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use InvalidArgumentException;

class Video extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['provider' => VideoProvider::class];
    }

    protected static function booted(): void
    {
        static::saving(function (Video $video) {
            if (($video->flat_id === null) === ($video->listing_id === null)) {
                throw new InvalidArgumentException('A video must belong to exactly one of flat or listing.');
            }
        });
    }

    public static function youtubeId(?string $url): ?string
    {
        if ($url && preg_match('~(?:youtu\.be/|youtube\.com/(?:watch\?v=|embed/|shorts/))([\w-]{11})~', $url, $m)) {
            return $m[1];
        }

        return null;
    }

    public function thumbnailUrl(): ?string
    {
        $id = static::youtubeId($this->url);

        return $id ? "https://img.youtube.com/vi/{$id}/hqdefault.jpg" : null;
    }

    public function embedUrl(): ?string
    {
        $id = static::youtubeId($this->url);

        return $id ? "https://www.youtube-nocookie.com/embed/{$id}?autoplay=1" : null;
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