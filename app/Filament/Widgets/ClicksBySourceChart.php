<?php

namespace App\Filament\Widgets;

use App\Models\LinkClick;
use Filament\Widgets\ChartWidget;

class ClicksBySourceChart extends ChartWidget
{
    protected static ?int $sort = 4;

    public function getHeading(): ?string
    {
        return 'Clicks by source (last 30 days)';
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $rows = LinkClick::query()
            ->where('created_at', '>=', now()->subDays(30))
            ->selectRaw("COALESCE(src, 'direct') as source, COUNT(*) as total")
            ->groupBy('source')
            ->orderByDesc('total')
            ->pluck('total', 'source');

        return [
            'datasets' => [['label' => 'Clicks', 'data' => $rows->values()->all()]],
            'labels' => $rows->keys()->all(),
        ];
    }
}