<?php

namespace App\Filament\Resources\Brokers\Tables;

use App\Models\Broker;
use App\Support\Phone;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class BrokersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('phone')->formatStateUsing(fn (?string $state) => Phone::mask($state)),
                TextColumn::make('license_no')->label('License no.'),
                IconColumn::make('is_active')->boolean(),
            ])
            ->defaultSort('name')
            ->recordActions([
                // Hidden attributes are not filled into the form by default.
                EditAction::make()->mutateRecordDataUsing(
                    fn (array $data, Broker $record): array => [...$data, ...$record->only(['phone', 'notes'])]
                ),
            ])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }
}