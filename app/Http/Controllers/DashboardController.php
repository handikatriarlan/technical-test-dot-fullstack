<?php

namespace App\Http\Controllers;

use App\Enums\ProjectStatus;
use App\Models\ActivityLog;
use App\Models\Client;
use App\Models\Project;
use App\Services\DashboardStatsService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(DashboardStatsService $statsService): View
    {
        $stats = $statsService->getStats();

        $upcomingDeadlines = Project::query()
            ->with('client')
            ->where('status', '!=', ProjectStatus::Completed->value)
            ->orderBy('deadline')
            ->limit(5)
            ->get();

        $recentActivities = ActivityLog::query()
            ->with('user')
            ->latest('created_at')
            ->limit(5)
            ->get();

        $clients = Client::query()->orderBy('name')->get(['id', 'name']);
        $statuses = ProjectStatus::cases();

        return view('dashboard', compact('stats', 'upcomingDeadlines', 'recentActivities', 'clients', 'statuses'));
    }
}
