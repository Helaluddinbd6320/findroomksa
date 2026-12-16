<?php

namespace App\Filament\RelationManagers;

use App\Enums\PhotoCategory;
use App\Models\Listing;
use App\Models\Photo;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Manage (caption, order, delete) photos. Uploads happen in the Media section of the parent form. */
class PhotosRelationManager extends RelationManager
{
    protected static string $relationship = 'photos';

    protected static ?string $title = 'Photos';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('category')->options(PhotoCategory::class)->required(),
            TextInput::make('caption')->maxLength(160),
            TextInput::make('sort_order')->numeric()->default(0),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => $this->photosQuery())
            ->recordTitleAttribute('caption')
            ->columns([
                ImageColumn::make('thumb_path')->label('Photo')->disk('public')->visibility('public')->imageHeight(64),
                TextColumn::make('category')->badge(),
                TextColumn::make('flat_id')
                    ->label('Belongs to')
                    ->formatStateUsing(fn ($state) => $state ? 'Flat (shared)' : 'This listing'),
                TextColumn::make('caption'),
            ])
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    /** Listing pages show the listing's own photos plus the shared photos of its flat. */
    protected function photosQuery(): Builder
    {
        $owner = $this->getOwnerRecord();

        if (! $owner instanceof Listing) {
            return $this->getRelationship()->getQuery();
        }

        return Photo::query()->where(function (Builder $query) use ($owner) {
            $query->where('listing_id', $owner->getKey());

            if ($owner->flat_id) {
                $query->orWhere('flat_id', $owner->flat_id);
            }
        });
    }
}