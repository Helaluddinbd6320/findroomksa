<?php

namespace App\Filament\Resources\Areas\RelationManagers;

use App\Enums\NeighborLevel;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Unique;

class NeighborLinksRelationManager extends RelationManager
{
    protected static string $relationship = 'neighborLinks';

    protected static ?string $title = 'Neighbors';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('neighbor_id')
                ->label('Neighbor area')
                ->relationship(
                    'neighbor',
                    'name',
                    modifyQueryUsing: fn (Builder $query, $livewire) => $query
                        ->whereKeyNot($livewire->getOwnerRecord()->getKey()),
                )
                ->searchable()
                ->preload()
                ->required()
                ->disabled(fn (string $operation): bool => $operation === 'edit')
                ->unique(
                    ignoreRecord: true,
                    modifyRuleUsing: fn (Unique $rule, $livewire) => $rule
                        ->where('area_id', $livewire->getOwnerRecord()->getKey()),
                ),
            Select::make('level')
                ->options(NeighborLevel::class)
                ->required(),
            // Anything saved here by hand wins over auto-compute.
            Hidden::make('is_manual')->default(true),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->columns([
                TextColumn::make('neighbor.name')->label('Neighbor')->searchable(),
                TextColumn::make('level')->badge(),
                IconColumn::make('is_manual')->label('Manual')->boolean(),
            ])
            ->headerActions([
                CreateAction::make()->label('Add neighbor'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}