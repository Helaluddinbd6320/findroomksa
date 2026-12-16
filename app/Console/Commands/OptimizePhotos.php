<?php

namespace App\Console\Commands;

use App\Models\Photo;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

class OptimizePhotos extends Command
{
    protected $signature = 'photos:optimize
        {--dry-run : Show what would change without writing files}
        {--limit=500 : Maximum number of photos to process in one run}
        {--min-kb=300 : Skip files smaller than this size unless they are wider than 1600px}';

    protected $description = 'Shrink oversized public photo copies and strip EXIF data';

    private const MAX_WIDTH = 1600;
    private const QUALITY = 80;

    public function handle(): int
    {
        $disk = Storage::disk('public');
        $manager = new ImageManager(new Driver());
        $dry = (bool) $this->option('dry-run');
        $limit = (int) $this->option('limit');
        $minBytes = (int) $this->option('min-kb') * 1024;

        $processed = 0;
        $savedBytes = 0;

        Photo::query()
            ->whereNotNull('path')
            ->orderBy('id')
            ->chunkById(50, function ($photos) use (&$processed, &$savedBytes, $disk, $manager, $dry, $limit, $minBytes) {
                foreach ($photos as $photo) {
                    if ($processed >= $limit) {
                        return false;
                    }

                    if (! $disk->exists($photo->path)) {
                        continue;
                    }

                    $before = $disk->size($photo->path);
                    $image = $manager->read($disk->get($photo->path));

                    if ($before < $minBytes && $image->width() <= self::MAX_WIDTH) {
                        continue;
                    }

                    $image->scaleDown(width: self::MAX_WIDTH);
                    $extension = strtolower(pathinfo($photo->path, PATHINFO_EXTENSION)) ?: 'jpg';
                    $encoded = (string) $image->encodeByExtension($extension, quality: self::QUALITY);

                    $processed++;

                    if (strlen($encoded) >= $before) {
                        continue; // Never replace a file with a bigger one.
                    }

                    $savedBytes += $before - strlen($encoded);
                    $this->line(sprintf('#%d %s: %d KB -> %d KB', $photo->id, $photo->path, $before / 1024, strlen($encoded) / 1024));

                    if (! $dry) {
                        $disk->put($photo->path, $encoded);
                    }
                }
            });

        $this->info(sprintf('%s %d photos, saved about %.1f MB.', $dry ? 'Would optimize' : 'Optimized', $processed, $savedBytes / 1048576));

        return self::SUCCESS;
    }
}