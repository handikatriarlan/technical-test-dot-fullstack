<?php

use App\Models\Client;
use App\Models\Project;
use App\Models\User;

test('admin views paginated clients with project counts and searches by name and email preserving query string', function (): void {
    $admin = User::factory()->admin()->create();
    $clients = Client::factory()->count(11)->create();
    $targetClient = Client::factory()->create([
        'name' => 'Nusantara Digital Labs',
        'email' => 'hello@nusantaralabs.example',
    ]);
    Project::factory()->count(3)->for($targetClient)->create();
    Project::factory()->for($clients->first())->create();

    $indexResponse = $this->actingAs($admin)->get('/clients');

    $indexResponse->assertOk()
        ->assertViewHas('clients', fn ($paginator): bool => $paginator->perPage() === 10
            && $paginator->count() === 10
            && $paginator->total() === 12);

    $nameSearchResponse = $this->actingAs($admin)->get('/clients?search=Nusantara');

    $nameSearchResponse->assertOk()
        ->assertSee('Nusantara Digital Labs')
        ->assertViewHas('clients', function ($paginator) use ($targetClient): bool {
            $match = $paginator->first();

            return $paginator->total() === 1
                && $match->id === $targetClient->id
                && $match->projects_count === 3;
        });

    $emailSearchResponse = $this->actingAs($admin)->get('/clients?search=nusantaralabs.example');

    $emailSearchResponse->assertOk()
        ->assertSee('Nusantara Digital Labs')
        ->assertViewHas('clients', fn ($paginator): bool => $paginator->total() === 1
            && $paginator->first()->id === $targetClient->id);

    $paginatedSearchClients = Client::factory()->count(11)->create([
        'name' => fn () => 'Alpha Group '.fake()->unique()->lexify('????'),
    ]);
    expect($paginatedSearchClients)->toHaveCount(11);

    $pagedResponse = $this->actingAs($admin)->get('/clients?search=Alpha+Group');

    $pagedResponse->assertOk()
        ->assertSee('search=Alpha%20Group', false);
});

test('admin creates a client and records an activity log entry', function (): void {
    $admin = User::factory()->admin()->create();

    $response = $this->actingAs($admin)->post('/clients', [
        'name' => 'Garuda Tech Solution',
        'email' => 'contact@garudatech.example',
        'phone' => '+6281234567890',
        'company_address' => 'Jl. Sudirman No. 10, Jakarta',
    ]);

    $response->assertRedirect(route('clients.index'))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('clients', [
        'name' => 'Garuda Tech Solution',
        'email' => 'contact@garudatech.example',
        'phone' => '+6281234567890',
    ]);

    $this->assertDatabaseHas('activity_logs', [
        'user_id' => $admin->id,
        'action' => 'created',
        'subject_type' => 'Client',
        'subject_name' => 'Garuda Tech Solution',
    ]);
});

test('client creation validates required name, valid email, and unique email', function (): void {
    $admin = User::factory()->admin()->create();
    Client::factory()->create(['email' => 'taken@example.com']);

    $missingResponse = $this->actingAs($admin)->post('/clients', [
        'name' => '',
        'email' => 'not-an-email',
    ]);

    $missingResponse->assertSessionHasErrors([
        'name' => 'Please enter the client name.',
        'email' => 'Please enter a valid email address.',
    ]);

    $duplicateResponse = $this->actingAs($admin)->post('/clients', [
        'name' => 'Duplicate Corp',
        'email' => 'taken@example.com',
    ]);

    $duplicateResponse->assertSessionHasErrors([
        'email' => 'This email address is already registered to another client.',
    ]);
});

test('admin views client detail page with related projects', function (): void {
    $admin = User::factory()->admin()->create();
    $client = Client::factory()->create([
        'name' => 'Sinar Harapan Media',
        'email' => 'ops@sinarharapan.example',
    ]);
    $project = Project::factory()->for($client)->create([
        'name' => 'Portal Revamp 2026',
    ]);

    $response = $this->actingAs($admin)->get(route('clients.show', $client));

    $response->assertOk()
        ->assertSee('Sinar Harapan Media')
        ->assertSee('ops@sinarharapan.example')
        ->assertSee($project->name);
});

test('admin updates a client keeping the same email address', function (): void {
    $admin = User::factory()->admin()->create();
    $client = Client::factory()->create([
        'name' => 'Old Client Name',
        'email' => 'same@client.example',
    ]);

    $response = $this->actingAs($admin)->put(route('clients.update', $client), [
        'name' => 'Updated Client Name',
        'email' => 'same@client.example',
        'phone' => '+628111222333',
        'company_address' => 'Bandung, Indonesia',
    ]);

    $response->assertRedirect(route('clients.index'));

    $this->assertDatabaseHas('clients', [
        'id' => $client->id,
        'name' => 'Updated Client Name',
        'email' => 'same@client.example',
        'phone' => '+628111222333',
    ]);
});

test('admin soft-deletes a client, views it in trash, and restores it', function (): void {
    $admin = User::factory()->admin()->create();
    $client = Client::factory()->create([
        'name' => 'Archivable Client',
    ]);

    $deleteResponse = $this->actingAs($admin)->delete(route('clients.destroy', $client));

    $deleteResponse->assertRedirect(route('clients.index'));
    $this->assertSoftDeleted('clients', ['id' => $client->id]);

    $trashResponse = $this->actingAs($admin)->get('/clients?trashed=only');

    $trashResponse->assertOk()
        ->assertSee('Archivable Client');

    $restoreResponse = $this->actingAs($admin)->patch(route('clients.restore', $client));

    $restoreResponse->assertRedirect(route('clients.index', ['trashed' => 'only']));
    $this->assertNotSoftDeleted('clients', ['id' => $client->id]);
});
