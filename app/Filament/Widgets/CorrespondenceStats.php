<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Correspondences\CorrespondenceResource;
use App\Filament\Widgets\Concerns\DailyCounts;
use App\Models\CorrespondenceAttachment;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class CorrespondenceStats extends StatsOverviewWidget
{
    use DailyCounts;

    protected static ?int $sort = 1;

    protected int|array|null $columns = 4;

    public static function canView(): bool
    {
        return CorrespondenceResource::canViewAny();
    }

    protected function getHeading(): ?string
    {
        return __('Correspondence');
    }

    protected function getStats(): array
    {
        // The resource query applies the admin's unit/category limits.
        $letters = fn () => CorrespondenceResource::getEloquentQuery();

        $thisMonth = $letters()->where('created_at', '>=', now()->startOfMonth())->count();
        $lastMonth = $letters()->whereBetween('created_at', [now()->subMonthNoOverflow()->startOfMonth(), now()->startOfMonth()])->count();
        $diff = $thisMonth - $lastMonth;

        $withProblems = $letters()->whereHas('attachments', fn ($a) => $a->where('file_status', '!=', CorrespondenceAttachment::STATUS_OK))->count();
        $attachments = CorrespondenceAttachment::whereIn('correspondence_id', $letters()->select('id'))->count();

        return [
            Stat::make(__('All letters'), number_format($letters()->count()))
                ->description(__(':count attachments', ['count' => number_format($attachments)]))
                ->url(CorrespondenceResource::getUrl()),
            Stat::make(__('Added this month'), number_format($thisMonth))
                ->description($lastMonth ? __(':diff vs last month', ['diff' => ($diff >= 0 ? '+' : '').$diff]) : __('No data for last month'))
                ->descriptionIcon($diff >= 0 ? Heroicon::ArrowTrendingUp : Heroicon::ArrowTrendingDown)
                ->color($diff >= 0 ? 'success' : 'danger')
                ->chart($this->dailyCounts($letters(), 'created_at', 30)),
            Stat::make(__('Last 7 days'), number_format($letters()->where('created_at', '>=', now()->subDays(7))->count()))
                ->description(__('Letters added'))
                ->color('primary')
                ->chart($this->dailyCounts($letters(), 'created_at', 7)),
            Stat::make(__('Letters with missing files'), number_format($withProblems))
                ->description($withProblems ? __('Review attachments') : __('All files present'))
                ->descriptionIcon($withProblems ? Heroicon::ExclamationTriangle : Heroicon::CheckCircle)
                ->color($withProblems ? 'danger' : 'success')
                ->url(CorrespondenceResource::getUrl('index', ['filters' => ['missing_files' => ['value' => 1]]])),
        ];
    }
}
