<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Users\UserResource;
use App\Models\SearchHistory;
use Filament\Widgets\Widget;

class TopSearchTerms extends Widget
{
    protected static ?int $sort = 5;

    protected string $view = 'filament.widgets.top-search-terms';

    public static function canView(): bool
    {
        return UserResource::canViewAny();
    }

    protected function getViewData(): array
    {
        return [
            'terms' => SearchHistory::where('created_at', '>=', now()->subDays(90))
                ->selectRaw('term, COUNT(*) as total')
                ->groupBy('term')
                ->orderByDesc('total')
                ->limit(10)
                ->pluck('total', 'term'),
        ];
    }
}
