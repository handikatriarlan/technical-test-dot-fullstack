<?php

use App\Enums\ProjectStatus;
use App\Models\Client;
use App\Models\Project;
use App\Models\User;

test('admin creates a project linked to a client', function (): void {
    $admin = User::factory()->admin()->create();
    $client = Client::factory()->create();

    $response = $this->actingAs($admin)->post('/projects', [
        'client_id' => $client->id,
        'name' => 'ERP Inventory Module',
        'description' => 'Warehouse stock tracking module.',
        'status' => ProjectStatus::InProgress->value,
        'progress' => 45,
        'deadline' => now()->addDays(20)->toDateString(),
        'budget' => 75000000,
    ]);

    $response->assertRedirect(route('projects.index'))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('projects', [
        'client_id' => $client->id,
        'name' => 'ERP Inventory Module',
        'status' => ProjectStatus::InProgress->value,
        'progress' => 45,
    ]);
});

test('project creation validates required and invalid field constraints', function (): void {
    $admin = User::factory()->admin()->create();
    $deletedClient = Client::factory()->create();
    $deletedClient->delete();

    $response = $this->actingAs($admin)->post('/projects', [
        'client_id' => $deletedClient->id,
        'name' => '',
        'status' => 'cancelled',
        'progress' => 120,
        'deadline' => 'not-a-date',
        'budget' => -5000,
    ]);

    $response->assertSessionHasErrors([
        'client_id',
        'name',
        'status' => 'Please select a valid project status (Pending, In Progress, or Completed).',
        'progress' => 'Progress cannot exceed 100%.',
        'deadline',
        'budget' => 'Budget cannot be negative.',
    ]);

    $missingClientResponse = $this->actingAs($admin)->post('/projects', [
        'client_id' => '',
        'name' => 'Valid Name',
        'status' => ProjectStatus::Pending->value,
        'progress' => -5,
        'deadline' => now()->addDays(5)->toDateString(),
    ]);

    $missingClientResponse->assertSessionHasErrors(['client_id', 'progress']);
});

test('projects index applies simultaneous filters and preserves query string', function (): void {
    $admin = User::factory()->admin()->create();
    $targetClient = Client::factory()->create();
    $otherClient = Client::factory()->create();

    $matchingProject = Project::factory()->for($targetClient)->create([
        'name' => 'Mobile Banking Rollout',
        'status' => ProjectStatus::InProgress,
        'deadline' => now()->subDays(5)->toDateString(),
    ]);

    Project::factory()->for($targetClient)->create([
        'name' => 'Mobile Banking Completed',
        'status' => ProjectStatus::Completed,
        'deadline' => now()->subDays(5)->toDateString(),
    ]);

    Project::factory()->for($targetClient)->create([
        'name' => 'Mobile Banking Future',
        'status' => ProjectStatus::InProgress,
        'deadline' => now()->addDays(10)->toDateString(),
    ]);

    Project::factory()->for($otherClient)->create([
        'name' => 'Mobile Banking Other Client',
        'status' => ProjectStatus::InProgress,
        'deadline' => now()->subDays(5)->toDateString(),
    ]);

    Project::factory()->count(11)->for($targetClient)->create([
        'name' => 'Mobile Banking Archive',
        'status' => ProjectStatus::InProgress,
        'deadline' => now()->subDays(3)->toDateString(),
    ]);

    $query = [
        'client_id' => $targetClient->id,
        'status' => ProjectStatus::InProgress->value,
        'search' => 'Rollout',
        'overdue' => '1',
    ];

    $exactResponse = $this->actingAs($admin)->get(route('projects.index', $query));

    $exactResponse->assertOk()
        ->assertSee('Mobile Banking Rollout')
        ->assertDontSee('Mobile Banking Completed')
        ->assertDontSee('Mobile Banking Future')
        ->assertDontSee('Mobile Banking Other Client')
        ->assertViewHas('projects', fn ($paginator): bool => $paginator->total() === 1
            && $paginator->first()->id === $matchingProject->id);

    $pagedQuery = [
        'client_id' => $targetClient->id,
        'status' => ProjectStatus::InProgress->value,
        'search' => 'Mobile Banking',
        'overdue' => '1',
    ];

    $pagedResponse = $this->actingAs($admin)->get(route('projects.index', $pagedQuery));

    $pagedResponse->assertOk()
        ->assertSee('client_id='.$targetClient->id, false)
        ->assertSee('status=in_progress', false)
        ->assertSee('overdue=1', false);
});

test('project detail renders cleanly and computes overdue and formatted budget accessors', function (): void {
    $admin = User::factory()->admin()->create();

    $overdueProject = Project::factory()->create([
        'name' => 'Delayed Warehouse API',
        'status' => ProjectStatus::InProgress,
        'deadline' => now()->subDays(3)->toDateString(),
        'budget' => 125000000,
    ]);

    $completedPastProject = Project::factory()->create([
        'status' => ProjectStatus::Completed,
        'deadline' => now()->subDays(3)->toDateString(),
        'budget' => 50000000,
    ]);

    $futureProject = Project::factory()->create([
        'status' => ProjectStatus::Pending,
        'deadline' => now()->addDays(10)->toDateString(),
        'budget' => null,
    ]);

    expect($overdueProject->is_overdue)->toBeTrue()
        ->and($overdueProject->formatted_budget)->toBe('Rp 125.000.000')
        ->and($completedPastProject->is_overdue)->toBeFalse()
        ->and($futureProject->is_overdue)->toBeFalse()
        ->and($futureProject->formatted_budget)->toBe('-');

    $response = $this->actingAs($admin)->get(route('projects.show', $overdueProject));

    $response->assertOk()
        ->assertSee('Delayed Warehouse API')
        ->assertSee('Rp 125.000.000');
});

test('admin updates, soft-deletes, and restores a project', function (): void {
    $admin = User::factory()->admin()->create();
    $project = Project::factory()->create([
        'name' => 'Initial Project',
        'status' => ProjectStatus::Pending,
        'progress' => 10,
    ]);

    $updateResponse = $this->actingAs($admin)->put(route('projects.update', $project), [
        'client_id' => $project->client_id,
        'name' => 'Renamed Project',
        'description' => 'Updated scope.',
        'status' => ProjectStatus::InProgress->value,
        'progress' => 65,
        'deadline' => now()->addDays(14)->toDateString(),
        'budget' => 90000000,
    ]);

    $updateResponse->assertRedirect(route('projects.index'));

    $this->assertDatabaseHas('projects', [
        'id' => $project->id,
        'name' => 'Renamed Project',
        'status' => ProjectStatus::InProgress->value,
        'progress' => 65,
    ]);

    $deleteResponse = $this->actingAs($admin)->delete(route('projects.destroy', $project));

    $deleteResponse->assertRedirect(route('projects.index'));
    $this->assertSoftDeleted('projects', ['id' => $project->id]);

    $restoreResponse = $this->actingAs($admin)->patch(route('projects.restore', $project));

    $restoreResponse->assertRedirect(route('projects.index', ['trashed' => 'only']));
    $this->assertNotSoftDeleted('projects', ['id' => $project->id]);
});

test('project store and update honor _redirect=back for inline modal flows', function (): void {
    $admin = User::factory()->admin()->create();
    $client = Client::factory()->create();

    $storeResponse = $this->actingAs($admin)
        ->from('/dashboard')
        ->post('/projects', [
            '_redirect' => 'back',
            'client_id' => $client->id,
            'name' => 'Modal Created Project',
            'description' => 'Created from dashboard modal.',
            'status' => ProjectStatus::Pending->value,
            'progress' => 20,
            'deadline' => now()->addDays(15)->toDateString(),
            'budget' => 50000000,
        ]);

    $storeResponse->assertRedirect('/dashboard')
        ->assertSessionHas('success');

    $project = Project::query()->where('name', 'Modal Created Project')->firstOrFail();

    $updateResponse = $this->actingAs($admin)
        ->from(route('projects.show', $project))
        ->put(route('projects.update', $project), [
            '_redirect' => 'back',
            'client_id' => $client->id,
            'name' => 'Modal Updated Project',
            'description' => 'Updated from detail modal.',
            'status' => ProjectStatus::InProgress->value,
            'progress' => 60,
            'deadline' => now()->addDays(10)->toDateString(),
            'budget' => 60000000,
        ]);

    $updateResponse->assertRedirect(route('projects.show', $project))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('projects', [
        'id' => $project->id,
        'name' => 'Modal Updated Project',
        'progress' => 60,
    ]);
});
