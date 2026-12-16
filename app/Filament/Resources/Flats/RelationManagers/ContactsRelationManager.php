<?php

namespace App\Filament\Resources\Flats\RelationManagers;

use App\Enums\ContactRole;
use App\Models\FlatContact;
use App\Support\Phone;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ContactsRelationManager extends RelationManager
{
    protected static string $relationship = 'contacts';

    protected static ?string $title = 'Contacts (private)';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('role')->options(ContactRole::class)->required(),
            TextInput::make('name')->required()->maxLength(120),
            TextInput::make('phone')->required()->password()->revealable()->autocomplete('off')->maxLength(20)
                ->helperText('Saved in international format, e.g. +966...'),
            Textarea::make('notes')->rows(2),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('role')->badge(),
                TextColumn::make('name'),
                TextColumn::make('phone')->formatStateUsing(fn (?string $state) => Phone::mask($state)),
            ])
            ->headerActions([CreateAction::make()])
            ->recordActions([
                EditAction::make()->mutateRecordDataUsing(
                    fn (array $data, FlatContact $record): array => [...$data, ...$record->only(['phone', 'notes'])]
                ),
                DeleteAction::make(),
            ]);
    }
}