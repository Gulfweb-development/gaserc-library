<?php

namespace App\Filament\Widgets\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;

trait DailyCounts
{
    /** Row counts per day for the last $days days (oldest first, zero-filled) — feeds stat sparklines. */
    protected function dailyCounts(Builder|QueryBuilder $query, string $column, int $days): array
    {
        $from = now()->subDays($days - 1)->startOfDay();
        $counts = $query->where($column, '>=', $from)
            ->selectRaw("DATE($column) as day, COUNT(*) as total")
            ->groupBy('day')
            ->pluck('total', 'day');

        return collect(range(0, $days - 1))
            ->map(fn (int $i) => (int) ($counts[$from->copy()->addDays($i)->toDateString()] ?? 0))
            ->all();
    }
}
