<?php

use App\Enums\ProjectStatus;
use App\Models\ActivityLog;
use App\Models\Client;
use App\Models\Project;
use App\Models\User;
use App\Services\DashboardStatsService;
use Illuminate\Support\Facades\Cache;

test('loading dashboard caches exact kpi counts and renders upcoming deadlines and recent activities', function (): void {
    Cache::flush();

    $admin = User::factory()->admin()->create();
    $client = Client::factory()->create(['name' => 'Apex Logistics']);
    Client::factory()->create(['name' => 'Beta Retail']);

    $activeProject = Project::factory()->for($client)->create([
        'name' => 'Fleet Tracker Rollout',
        'status' => ProjectStatus::InProgress,
        'deadline' => now()->addDays(4)->toDateString(),
    ]);
    Project::factory()->for($client)->create([
        'name' => 'Legacy Cutoff',
        'status' => ProjectStatus::Pending,
        'deadline' => now()->subDays(2)->toDateString(),
    ]);
    Project::factory()->for($client)->create([
        'name' => 'Warehouse Launch',
        'status' => ProjectStatus::Completed,
        'deadline' => now()->subDays(6)->toDateString(),
    ]);

    ActivityLog::factory()->for($admin)->create([
        'description' => 'Reviewed quarterly delivery milestone.',
    ]);

    $response = $this->actingAs($admin)->get('/dashboard');

    $response->assertOk()
        ->assertSee($activeProject->name)
        ->assertSee('Reviewed quarterly delivery milestone.');

    expect(Cache::has(DashboardStatsService::CACHE_KEY))->toBeTrue();

    $cached = Cache::get(DashboardStatsService::CACHE_KEY);

    expect($cached['total_clients'])->toBe(2)
        ->and($cached['active_projects'])->toBe(1)
        ->and($cached['completed_projects'])->toBe(1)
        ->and($cached['overdue_projects'])->toBe(1)
        ->and($cached['status_distribution'])->toHaveCount(3);
});

test('client observer invalidates dashboard stats cache on create, update, and delete', function (): void {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get('/dashboard')->assertOk();
    expect(Cache::has(DashboardStatsService::CACHE_KEY))->toBeTrue();

    $client = Client::factory()->create();
    expect(Cache::has(DashboardStatsService::CACHE_KEY))->toBeFalse();

    $this->actingAs($admin)->get('/dashboard')->assertOk();
    expect(Cache::has(DashboardStatsService::CACHE_KEY))->toBeTrue();

    $client->update(['name' => 'Renamed Client']);
    expect(Cache::has(DashboardStatsService::CACHE_KEY))->toBeFalse();

    $this->actingAs($admin)->get('/dashboard')->assertOk();
    expect(Cache::has(DashboardStatsService::CACHE_KEY))->toBeTrue();

    $client->delete();
    expect(Cache::has(DashboardStatsService::CACHE_KEY))->toBeFalse();
});

test('project observer invalidates dashboard stats cache on create, update, and delete', function (): void {
    $admin = User::factory()->admin()->create();
    $client = Client::factory()->create();

    $this->actingAs($admin)->get('/dashboard')->assertOk();
    expect(Cache::has(DashboardStatsService::CACHE_KEY))->toBeTrue();

    $project = Project::factory()->for($client)->create();
    expect(Cache::has(DashboardStatsService::CACHE_KEY))->toBeFalse();

    $this->actingAs($admin)->get('/dashboard')->assertOk();
    expect(Cache::has(DashboardStatsService::CACHE_KEY))->toBeTrue();

    $project->update(['progress' => 75]);
    expect(Cache::has(DashboardStatsService::CACHE_KEY))->toBeFalse();

    $this->actingAs($admin)->get('/dashboard')->assertOk();
    expect(Cache::has(DashboardStatsService::CACHE_KEY))->toBeTrue();

    $project->delete();
    expect(Cache::has(DashboardStatsService::CACHE_KEY))->toBeFalse();
});
