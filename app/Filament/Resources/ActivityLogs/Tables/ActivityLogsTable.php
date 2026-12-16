<?php

namespace App\Filament\Resources\ActivityLogs\Tables;

use App\Models\User;
use Carbon\Carbon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Spatie\Activitylog\Models\Activity;

class ActivityLogsTable
{
    private const TIMEZONE = 'Asia/Riyadh';

    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')
                    ->label('When')
                    ->dateTime('d M Y H:i', self::TIMEZONE)
                    ->sortable(),
                TextColumn::make('causer.name')->label('By')->placeholder('System'),
                TextColumn::make('event')->badge()->sortable(),
                TextColumn::make('subject_type')
                    ->label('Record')
                    ->formatStateUsing(fn (?string $state, Activity $record): string => $state ? class_basename($state) . ' #' . $record->subject_id : '—'),
                TextColumn::make('description')->wrap(),
                TextColumn::make('changes')
                    ->getStateUsing(fn (Activity $record): array => self::changeLines($record))
                    ->listWithLineBreaks()
                    ->limitList(3)
                    ->expandableLimitedList()
                    ->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('causer_id')
                    ->label('User')
                    ->options(fn (): array => User::query()->orderBy('name')->pluck('name', 'id')->all()),
                SelectFilter::make('subject_type')
                    ->label('Record type')
                    ->options(fn (): array => Activity::query()
                        ->whereNotNull('subject_type')->distinct()->pluck('subject_type')
                        ->mapWithKeys(fn (string $class): array => [$class => class_basename($class)])
                        ->all()),
                SelectFilter::make('event')
                    ->options(fn (): array => Activity::query()
                        ->whereNotNull('event')->distinct()->pluck('event', 'event')->all()),
            ]);
    }

    /** @return array<int, string> */
    private static function changeLines(Activity $activity): array
    {
        $changes = collect($activity->attribute_changes)->toArray();
        $new = $changes['attributes'] ?? [];
        $old = $changes['old'] ?? [];
        $lines = [];

        foreach ($new as $key => $value) {
            $lines[] = array_key_exists($key, $old)
                ? "{$key}: " . self::format($old[$key]) . ' → ' . self::format($value)
                : "{$key}: " . self::format($value);
        }

        // Deleted records only have "old" values.
        foreach ($old as $key => $value) {
            if (! array_key_exists($key, $new)) {
                $lines[] = "{$key}: " . self::format($value);
            }
        }

        // Custom properties, e.g. link_sent: listing, to.
        foreach (collect($activity->properties)->toArray() as $key => $value) {
            $lines[] = "{$key}: " . self::format($value);
        }

        return $lines;
    }

    private static function format(mixed $value): string
    {
        if (is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}T/', $value)) {
            return Carbon::parse($value)->timezone(self::TIMEZONE)->format('d M H:i');
        }

        return match (true) {
            $value === null => 'null',
            is_bool($value) => $value ? 'true' : 'false',
            is_scalar($value) => (string) $value,
            default => (string) json_encode($value),
        };
    }
}