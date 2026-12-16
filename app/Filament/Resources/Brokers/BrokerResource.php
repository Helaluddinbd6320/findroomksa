<?php

namespace App\Filament\Resources\Brokers;

use App\Filament\Resources\Brokers\Pages\ManageBrokers;
use App\Filament\Resources\Brokers\Schemas\BrokerForm;
use App\Filament\Resources\Brokers\Tables\BrokersTable;
use App\Models\Broker;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class BrokerResource extends Resource
{
    protected static ?string $model = Broker::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBriefcase;

    protected static string|UnitEnum|null $navigationGroup = 'Setup';

    protected static ?int $navigationSort = 30;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return BrokerForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return BrokersTable::configure($table);
    }

    public static function getPages(): array
    {
        return ['index' => ManageBrokers::route('/')];
    }
}