<?php

namespace App\Services;

use App\Enums\ProjectStatus;
use App\Models\Client;
use App\Models\Project;
use Illuminate\Support\Facades\Cache;

class DashboardStatsService
{
    public const CACHE_KEY = 'dashboard.stats';

    public const CACHE_TTL_SECONDS = 300;

    /**
     * @return array{
     *     total_clients: int,
     *     active_projects: int,
     *     completed_projects: int,
     *     pending_projects: int,
     *     overdue_projects: int,
     *     total_projects: int,
     *     active_budget: float,
     *     status_distribution: array<int, array{key: string, label: string, count: int, color: string}>,
     *     cached_at: string
     * }
     */
    public function getStats(): array
    {
        return Cache::remember(self::CACHE_KEY, self::CACHE_TTL_SECONDS, function (): array {
            $statusCounts = Project::query()
                ->selectRaw('status, COUNT(*) as aggregate')
                ->groupBy('status')
                ->pluck('aggregate', 'status');

            $pendingCount = (int) ($statusCounts->get(ProjectStatus::Pending->value) ?? 0);
            $activeCount = (int) ($statusCounts->get(ProjectStatus::InProgress->value) ?? 0);
            $completedCount = (int) ($statusCounts->get(ProjectStatus::Completed->value) ?? 0);

            $statusDistribution = array_map(
                static fn (ProjectStatus $status): array => [
                    'key' => $status->value,
                    'label' => $status->label(),
                    'count' => (int) ($statusCounts->get($status->value) ?? 0),
                    'color' => $status->chartColor(),
                ],
                ProjectStatus::cases(),
            );

            return [
                'total_clients' => Client::query()->count(),
                'active_projects' => $activeCount,
                'completed_projects' => $completedCount,
                'pending_projects' => $pendingCount,
                'overdue_projects' => Project::overdue()->count(),
                'total_projects' => $pendingCount + $activeCount + $completedCount,
                'active_budget' => (float) Project::query()
                    ->where('status', '!=', ProjectStatus::Completed->value)
                    ->sum('budget'),
                'status_distribution' => $statusDistribution,
                'cached_at' => now()->toIso8601String(),
            ];
        });
    }

    public function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
