<?php

use App\Enums\ProjectStatus;
use App\Models\Client;
use App\Models\Project;
use App\Models\User;

test('staff can view resources and create or update projects', function (): void {
    $staff = User::factory()->staff()->create();
    $client = Client::factory()->create();
    $project = Project::factory()->for($client)->create([
        'name' => 'Staff Visible Project',
        'status' => ProjectStatus::Pending,
    ]);

    $this->actingAs($staff)->get('/dashboard')->assertOk();
    $this->actingAs($staff)->get('/clients')->assertOk();
    $this->actingAs($staff)->get(route('clients.show', $client))->assertOk();
    $this->actingAs($staff)->get('/projects')->assertOk();
    $this->actingAs($staff)->get(route('projects.show', $project))->assertOk();

    $createResponse = $this->actingAs($staff)->post('/projects', [
        'client_id' => $client->id,
        'name' => 'Staff Created Project',
        'status' => ProjectStatus::InProgress->value,
        'progress' => 30,
        'deadline' => now()->addDays(15)->toDateString(),
        'budget' => 45000000,
    ]);

    $createResponse->assertRedirect(route('projects.index'));
    $this->assertDatabaseHas('projects', ['name' => 'Staff Created Project']);

    $updateResponse = $this->actingAs($staff)->put(route('projects.update', $project), [
        'client_id' => $client->id,
        'name' => 'Staff Updated Project',
        'status' => ProjectStatus::InProgress->value,
        'progress' => 50,
        'deadline' => now()->addDays(12)->toDateString(),
        'budget' => 55000000,
    ]);

    $updateResponse->assertRedirect(route('projects.index'));
    $this->assertDatabaseHas('projects', [
        'id' => $project->id,
        'name' => 'Staff Updated Project',
    ]);
});

test('staff cannot delete clients or projects and records remain intact', function (): void {
    $staff = User::factory()->staff()->create();
    $client = Client::factory()->create();
    $project = Project::factory()->for($client)->create();

    $this->actingAs($staff)->delete(route('clients.destroy', $client))->assertForbidden();
    $this->actingAs($staff)->delete(route('projects.destroy', $project))->assertForbidden();

    $this->assertNotSoftDeleted('clients', ['id' => $client->id]);
    $this->assertNotSoftDeleted('projects', ['id' => $project->id]);
});

test('staff cannot create, edit, update, or restore clients', function (): void {
    $staff = User::factory()->staff()->create();
    $client = Client::factory()->create();
    $trashedClient = Client::factory()->create();
    $trashedClient->delete();

    $this->actingAs($staff)->get('/clients/create')->assertForbidden();
    $this->actingAs($staff)->post('/clients', [
        'name' => 'Unauthorized Client',
        'email' => 'unauth@example.com',
    ])->assertForbidden();
    $this->actingAs($staff)->get(route('clients.edit', $client))->assertForbidden();
    $this->actingAs($staff)->put(route('clients.update', $client), [
        'name' => 'Mutated Name',
        'email' => $client->email,
    ])->assertForbidden();
    $this->actingAs($staff)->patch(route('clients.restore', $trashedClient))->assertForbidden();
});

test('staff cannot restore projects or export csv and pdf', function (): void {
    $staff = User::factory()->staff()->create();
    $trashedProject = Project::factory()->create();
    $trashedProject->delete();

    $this->actingAs($staff)->patch(route('projects.restore', $trashedProject))->assertForbidden();
    $this->actingAs($staff)->get(route('projects.export.csv'))->assertForbidden();
    $this->actingAs($staff)->get(route('projects.export.pdf'))->assertForbidden();
});

test('rendered client and project indexes hide delete, trash, and export controls for staff', function (): void {
    $staff = User::factory()->staff()->create();
    $client = Client::factory()->create(['name' => 'Protected Client']);
    Project::factory()->for($client)->create(['name' => 'Protected Project']);

    $clientsHtml = $this->actingAs($staff)->get('/clients')->assertOk()->getContent();
    expect($clientsHtml)
        ->not->toContain('trashed=only')
        ->not->toContain('Move Protected Client to trash')
        ->not->toContain("confirmDeleteClient({$client->id})")
        ->not->toContain('create-client-form')
        ->not->toMatch('/<button[^>]*>\s*Delete\s*<\/button>/i');

    $projectsHtml = $this->actingAs($staff)->get('/projects')->assertOk()->getContent();
    expect($projectsHtml)
        ->not->toContain('trashed=only')
        ->not->toContain('Move project to trash?')
        ->not->toContain(route('projects.export.csv'))
        ->not->toContain(route('projects.export.pdf'));
});
