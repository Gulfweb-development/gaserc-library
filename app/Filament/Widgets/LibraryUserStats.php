<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Users\UserResource;
use App\Filament\Widgets\Concerns\DailyCounts;
use App\Models\SearchHistory;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

class LibraryUserStats extends StatsOverviewWidget
{
    use DailyCounts;

    protected static ?int $sort = 2;

    protected int|array|null $columns = 4;

    public static function canView(): bool
    {
        return UserResource::canViewAny();
    }

    protected function getHeading(): ?string
    {
        return __('Library users');
    }

    protected function getStats(): array
    {
        $pivot = fn () => DB::table('correspondence_user');

        return [
            Stat::make(__('Registered users'), number_format(User::count()))
                ->description(__(':count new this month', ['count' => User::where('created_at', '>=', now()->startOfMonth())->count()]))
                ->url(UserResource::getUrl()),
            Stat::make(__('Searches (30 days)'), number_format(SearchHistory::where('created_at', '>=', now()->subDays(30))->count()))
                ->description(__('Search terms entered'))
                ->color('primary')
                ->chart($this->dailyCounts(SearchHistory::query(), 'created_at', 30)),
            Stat::make(__('Letters viewed (30 days)'), number_format($pivot()->where('viewed_at', '>=', now()->subDays(30))->count()))
                ->description(__('Distinct user/letter views'))
                ->color('success')
                ->chart($this->dailyCounts($pivot(), 'viewed_at', 30)),
            Stat::make(__('Saved letters'), number_format($pivot()->whereNotNull('saved_at')->count()))
                ->description(__('Bookmarked by users')),
        ];
    }
}
