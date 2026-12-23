<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Correspondences\CorrespondenceResource;
use App\Models\MessageType;
use Filament\Widgets\ChartWidget;

class MessageTypeChart extends ChartWidget
{
    protected static ?int $sort = 4;

    protected ?string $maxHeight = '260px';

    public static function canView(): bool
    {
        return CorrespondenceResource::canViewAny();
    }

    public function getHeading(): string
    {
        return __('Letters by message type');
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getOptions(): array
    {
        return ['scales' => ['x' => ['display' => false], 'y' => ['display' => false]]];
    }

    protected function getData(): array
    {
        $counts = CorrespondenceResource::getEloquentQuery()
            ->selectRaw('message_type_id, COUNT(*) as total')
            ->groupBy('message_type_id')
            ->pluck('total', 'message_type_id');
        $names = MessageType::whereKey($counts->keys()->filter())->get()
            ->mapWithKeys(fn (MessageType $type) => [$type->getKey() => $type->localizedName()]);

        return [
            'datasets' => [[
                'data' => $counts->values()->all(),
                'backgroundColor' => ['#6366f1', '#22c55e', '#f59e0b', '#ef4444', '#06b6d4', '#a855f7', '#94a3b8'],
            ]],
            'labels' => $counts->keys()->map(fn ($id) => $names[$id] ?? __('No type'))->all(),
        ];
    }
}
