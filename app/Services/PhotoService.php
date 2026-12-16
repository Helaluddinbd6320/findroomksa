<?php

namespace App\Services;

use App\Enums\PhotoCategory;
use App\Models\Flat;
use App\Models\Listing;
use App\Models\Photo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Intervention\Image\Typography\FontFactory;
use RuntimeException;

class PhotoService
{
    private ImageManager $images;

    public function __construct()
    {
        $this->images = new ImageManager(new Driver());
    }

    /** Process one temporary upload (on the private "local" disk) into a Photo row. */
    public function store(Listing|Flat $owner, string $tmpPath, PhotoCategory $category): Photo
    {
        $local = Storage::disk('local');
        $public = Storage::disk('public');

        $bytes = $local->get($tmpPath);
        [$main, $thumb] = $this->render($bytes, $this->label($owner, $category)); // fails early if font is missing

        $dir = ($owner instanceof Listing ? 'listings/' : 'flats/').$owner->getKey();
        $name = (string) Str::uuid();
        $originalPath = "photos/originals/{$dir}/{$name}.".(pathinfo($tmpPath, PATHINFO_EXTENSION) ?: 'jpg');
        $path = "photos/{$dir}/{$name}.jpg";
        $thumbPath = "photos/{$dir}/{$name}_thumb.jpg";

        $local->put($originalPath, $bytes);
        $public->put($path, $main);
        $public->put($thumbPath, $thumb);
        $local->delete($tmpPath);

        return $owner->photos()->create([
            'category' => $category,
            'path' => $path,
            'thumb_path' => $thumbPath,
            'original_path' => $originalPath,
            'sort_order' => ((int) $owner->photos()->max('sort_order')) + 1,
        ]);
    }

    /** Re-render watermarked copies from the originals (use after a listing code change). */
    public function regenerateForListing(Listing $listing): void
    {
        foreach ($listing->photos as $photo) {
            [$main, $thumb] = $this->render(
                Storage::disk('local')->get($photo->original_path),
                $this->label($listing, $photo->category),
            );
            Storage::disk('public')->put($photo->path, $main);
            Storage::disk('public')->put($photo->thumb_path, $thumb);
        }
    }

    /** Room photos: site name + listing code. Shared flat photos: site name only. */
    private function label(Listing|Flat $owner, PhotoCategory $category): string
    {
        $site = config('app.name');

        return ($owner instanceof Listing && $category === PhotoCategory::Room)
            ? "{$site} · {$owner->code}"
            : $site;
    }

    /** @return array{0: string, 1: string} [watermarked jpeg, thumbnail jpeg] */
    private function render(string $bytes, string $label): array
    {
        $font = config('listings.photos.font');
        if (! is_file($font)) {
            throw new RuntimeException("Watermark font not found: {$font}. Put Inter-Bold.ttf in resources/fonts/.");
        }

        $image = $this->images->read($bytes)->scaleDown(width: config('listings.photos.max_width'));
        $size = max(18, (int) round($image->width() * 0.035));

        // GD's stroke needs an opaque color, so draw a soft shadow first, then the text.
        foreach ([['rgba(0, 0, 0, 0.45)', 2], ['rgba(255, 255, 255, 0.8)', 0]] as [$color, $offset]) {
            $image->text($label, $image->width() - 16 + $offset, $image->height() - 16 + $offset, function (FontFactory $f) use ($font, $size, $color) {
                $f->filename($font);
                $f->size($size);
                $f->color($color);
                $f->align('right');
                $f->valign('bottom');
            });
        }

        $main = $image->toJpeg(config('listings.photos.quality'))->toString();
        $thumb = $this->images->read($main)->scaleDown(width: config('listings.photos.thumb_width'))->toJpeg(80)->toString();

        return [$main, $thumb];
    }
}