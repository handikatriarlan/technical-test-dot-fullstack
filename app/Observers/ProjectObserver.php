<?php

namespace App\Observers;

use App\Enums\ProjectStatus;
use App\Mail\ProjectStatusNotification;
use App\Models\ActivityLog;
use App\Models\Project;
use App\Services\DashboardStatsService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;

class ProjectObserver
{
    public function __construct(
        public DashboardStatsService $dashboardStats,
    ) {}

    public function created(Project $project): void
    {
        $this->dashboardStats->forget();
        $this->log($project, 'created', "Created project {$project->name}.");

        $clientEmail = $project->client?->email;
        if ($clientEmail !== null && $clientEmail !== '') {
            Mail::to($clientEmail)->queue(new ProjectStatusNotification($project, 'created'));
        }
    }

    public function updated(Project $project): void
    {
        $this->dashboardStats->forget();

        if ($project->wasChanged('status')) {
            $statusLabel = $project->status->label();
            $this->log($project, 'status_changed', "Changed status for {$project->name} to {$statusLabel}.");

            if ($project->status === ProjectStatus::Completed) {
                $clientEmail = $project->client?->email;
                if ($clientEmail !== null && $clientEmail !== '') {
                    Mail::to($clientEmail)->queue(new ProjectStatusNotification($project, 'completed'));
                }
            }

            return;
        }

        $this->log($project, 'updated', "Updated project {$project->name}.");
    }

    public function deleted(Project $project): void
    {
        $this->dashboardStats->forget();
        $this->log($project, 'deleted', "Archived project {$project->name}.");
    }

    public function restored(Project $project): void
    {
        $this->dashboardStats->forget();
        $this->log($project, 'restored', "Restored project {$project->name}.");
    }

    private function log(Project $project, string $action, string $description): void
    {
        ActivityLog::query()->create([
            'user_id' => Auth::id(),
            'action' => $action,
            'subject_type' => 'Project',
            'subject_name' => $project->name,
            'description' => $description,
        ]);
    }
}
