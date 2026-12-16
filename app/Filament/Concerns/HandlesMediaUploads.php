<?php

namespace App\Filament\Concerns;

use App\Enums\PhotoCategory;
use App\Enums\VideoProvider;
use App\Models\Flat;
use App\Models\Listing;
use App\Services\PhotoService;
use Illuminate\Support\Arr;

/** Shared by Create/Edit pages of Listing and Flat. */
trait HandlesMediaUploads
{
    /** @var array<string, array<int, string>> */
    protected array $pendingUploads = [];

    protected bool $videoSubmitted = false;

    protected ?string $pendingVideoUrl = null;

    /** Take the non-column fields out of the form data before it reaches the model. */
    protected function pullMedia(array $data): array
    {
        foreach (['room', 'kitchen', 'bathroom', 'building'] as $category) {
            $this->pendingUploads[$category] = array_values(Arr::wrap($data["upload_{$category}"] ?? []));
            unset($data["upload_{$category}"]);
        }

        $this->videoSubmitted = array_key_exists('video_url', $data);
        $this->pendingVideoUrl = filled($data['video_url'] ?? null) ? trim($data['video_url']) : null;
        unset($data['video_url']);

        return $data;
    }

    protected function saveMedia(Listing|Flat $record): void
    {
        $service = app(PhotoService::class);

        foreach ($this->pendingUploads as $key => $paths) {
            $category = PhotoCategory::from($key);
            // Room photos belong to the listing; kitchen/bathroom/building belong to the flat.
            $owner = ($record instanceof Listing && $category !== PhotoCategory::Room) ? $record->flat : $record;

            foreach ($paths as $path) {
                $service->store($owner, $path, $category);
            }

            data_set($this->data, "upload_{$key}", []); // clear the upload tile after processing
        }

        if ($this->videoSubmitted) {
            $this->pendingVideoUrl
                ? $record->videos()->updateOrCreate([], ['provider' => VideoProvider::Youtube, 'url' => $this->pendingVideoUrl])
                : $record->videos()->delete();
        }

        $this->pendingUploads = [];
    }

    /** Hidden (private) attributes are not filled into forms by default: restore them for the edit form. */
    protected function restorePrivateData(array $data, array $privateKeys): array
    {
        $record = $this->getRecord();

        return array_merge($data, $record->only($privateKeys), [
            'video_url' => $record->videos()->value('url'),
        ]);
    }
}