<?php

use App\Enums\ProjectStatus;
use App\Models\Client;
use App\Models\Project;
use App\Models\User;

test('admin exports filtered csv with utf-8 bom, header row, and matching projects only', function (): void {
    $admin = User::factory()->admin()->create();
    $targetClient = Client::factory()->create(['name' => 'Export Target Client']);
    $otherClient = Client::factory()->create(['name' => 'Other Client']);

    $matchingProject = Project::factory()->for($targetClient)->create([
        'name' => 'Included CSV Project',
        'status' => ProjectStatus::InProgress,
        'progress' => 55,
        'budget' => 120000000,
    ]);
    Project::factory()->for($targetClient)->create([
        'name' => 'Excluded Status Project',
        'status' => ProjectStatus::Completed,
    ]);
    Project::factory()->for($otherClient)->create([
        'name' => 'Excluded Client Project',
        'status' => ProjectStatus::InProgress,
    ]);

    $response = $this->actingAs($admin)->get(route('projects.export.csv', [
        'client_id' => $targetClient->id,
        'status' => ProjectStatus::InProgress->value,
    ]));

    $response->assertOk();
    expect($response->headers->get('content-type'))->toContain('text/csv');

    $content = $response->streamedContent();

    expect($content)
        ->toStartWith("\xEF\xBB\xBF")
        ->toContain('"Project Name",Client,Status,"Progress (%)",Deadline,Overdue,"Budget (IDR)"')
        ->toContain($matchingProject->name)
        ->toContain('Export Target Client')
        ->not->toContain('Excluded Status Project')
        ->not->toContain('Excluded Client Project');
});

test('admin exports filtered pdf returning a valid pdf document', function (): void {
    $admin = User::factory()->admin()->create();

    Project::factory()->create([
        'name' => 'Completed PDF Project',
        'status' => ProjectStatus::Completed,
        'progress' => 100,
    ]);
    Project::factory()->create([
        'name' => 'Pending PDF Project',
        'status' => ProjectStatus::Pending,
        'progress' => 10,
    ]);

    $response = $this->actingAs($admin)->get(route('projects.export.pdf', [
        'status' => ProjectStatus::Completed->value,
    ]));

    $response->assertOk();
    expect($response->headers->get('content-type'))->toContain('application/pdf')
        ->and($response->getContent())->toStartWith('%PDF-');
});
