<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Correspondences\CorrespondenceResource;
use Filament\Widgets\ChartWidget;

class CorrespondencesPerMonthChart extends ChartWidget
{
    protected static ?int $sort = 3;

    protected ?string $maxHeight = '260px';

    public static function canView(): bool
    {
        return CorrespondenceResource::canViewAny();
    }

    public function getHeading(): string
    {
        return __('Letters per month — last 12 months');
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getData(): array
    {
        $from = now()->subMonths(11)->startOfMonth();
        $counts = CorrespondenceResource::getEloquentQuery()
            ->where('message_date', '>=', $from)
            // SUBSTR, not DATE_FORMAT: works on MySQL and the SQLite test database.
            ->selectRaw('SUBSTR(message_date, 1, 7) as month, COUNT(*) as total')
            ->groupBy('month')
            ->pluck('total', 'month');

        $months = collect(range(0, 11))->map(fn (int $i) => $from->copy()->addMonths($i));

        return [
            'datasets' => [[
                'label' => __('Letters'),
                'data' => $months->map(fn ($m) => (int) ($counts[$m->format('Y-m')] ?? 0))->all(),
                'fill' => true,
                'tension' => 0.4,
            ]],
            'labels' => $months->map(fn ($m) => $m->translatedFormat('M Y'))->all(),
        ];
    }
}
