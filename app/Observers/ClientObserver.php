<?php

namespace App\Observers;

use App\Models\ActivityLog;
use App\Models\Client;
use App\Services\DashboardStatsService;
use Illuminate\Support\Facades\Auth;

class ClientObserver
{
    public function __construct(
        public DashboardStatsService $dashboardStats,
    ) {}

    public function created(Client $client): void
    {
        $this->dashboardStats->forget();
        $this->log($client, 'created', "Added client {$client->name}.");
    }

    public function updated(Client $client): void
    {
        $this->dashboardStats->forget();
        $this->log($client, 'updated', "Updated client {$client->name}.");
    }

    public function deleted(Client $client): void
    {
        $this->dashboardStats->forget();
        $this->log($client, 'deleted', "Archived client {$client->name}.");
    }

    public function restored(Client $client): void
    {
        $this->dashboardStats->forget();
        $this->log($client, 'restored', "Restored client {$client->name}.");
    }

    private function log(Client $client, string $action, string $description): void
    {
        ActivityLog::query()->create([
            'user_id' => Auth::id(),
            'action' => $action,
            'subject_type' => 'Client',
            'subject_name' => $client->name,
            'description' => $description,
        ]);
    }
}
