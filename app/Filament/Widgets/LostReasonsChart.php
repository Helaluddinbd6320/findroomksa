<?php

namespace App\Filament\Widgets;

use App\Models\RoomRequest;
use Filament\Widgets\ChartWidget;

class LostReasonsChart extends ChartWidget
{
    protected static ?int $sort = 5;

    private const LABELS = [
        'price_too_high' => 'Price too high',
        'area_not_available' => 'Area not available',
        'found_elsewhere' => 'Found elsewhere',
        'no_response' => 'No response',
        'other' => 'Other',
    ];

    public function getHeading(): ?string
    {
        return 'Why requests were lost (last 90 days)';
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $rows = RoomRequest::query()
            ->where('status', 'lost')
            ->where('updated_at', '>=', now()->subDays(90))
            ->selectRaw('lost_reason, COUNT(*) as total')
            ->groupBy('lost_reason')
            ->pluck('total', 'lost_reason');

        return [
            'datasets' => [['label' => 'Requests', 'data' => $rows->values()->all()]],
            'labels' => $rows->keys()->map(fn ($key): string => self::LABELS[$key] ?? 'Unknown')->all(),
        ];
    }
}