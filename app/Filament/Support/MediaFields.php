<?php

namespace App\Filament\Support;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;

class MediaFields
{
    /** Temporary upload field. Files are processed by PhotoService after save. */
    public static function upload(string $category, string $label): FileUpload
    {
        return FileUpload::make("upload_{$category}")
            ->label($label)
            ->multiple()
            ->image()
            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
            ->maxSize(10240)
            ->maxFiles(config('listings.photos.max_per_upload'))
            ->reorderable()
            ->panelLayout('grid')
            ->disk('local')
            ->directory('tmp/photo-uploads')
            ->visibility('private');
    }

    public static function video(): TextInput
    {
        return TextInput::make('video_url')
            ->label('Video link (YouTube, Unlisted)')
            ->url()
            ->regex('~^https?://(www\.|m\.)?(youtube\.com|youtu\.be)/~i')
            ->maxLength(255)
            ->placeholder('https://youtu.be/...')
            ->helperText('Keep clips 15-30 seconds. Never upload video files to this server.');
    }
}