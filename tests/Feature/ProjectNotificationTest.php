<?php

use App\Enums\ProjectStatus;
use App\Mail\ProjectStatusNotification;
use App\Models\Client;
use App\Models\Project;
use App\Providers\AppServiceProvider;
use Illuminate\Support\Facades\Mail;

test('creating a project queues a created notification email to the client', function (): void {
    Mail::fake();

    $client = Client::factory()->create([
        'email' => 'client@acme.example',
    ]);

    $project = Project::factory()->for($client)->create([
        'name' => 'Cloud Migration',
        'status' => ProjectStatus::Pending,
    ]);

    Mail::assertQueued(ProjectStatusNotification::class, function (ProjectStatusNotification $mail) use ($project, $client): bool {
        return $mail->hasTo($client->email)
            && $mail->project->is($project)
            && $mail->eventType === 'created';
    });
});

test('transitioning a project status to completed queues a completed notification email', function (): void {
    Mail::fake();

    $client = Client::factory()->create([
        'email' => 'owner@studio.example',
    ]);
    $project = Project::factory()->for($client)->create([
        'status' => ProjectStatus::InProgress,
        'progress' => 80,
    ]);

    Mail::fake();

    $project->update([
        'status' => ProjectStatus::Completed,
        'progress' => 100,
    ]);

    Mail::assertQueued(ProjectStatusNotification::class, 1);
    Mail::assertQueued(ProjectStatusNotification::class, function (ProjectStatusNotification $mail) use ($project, $client): bool {
        return $mail->hasTo($client->email)
            && $mail->project->is($project)
            && $mail->eventType === 'completed';
    });
});

test('updating progress or budget without transitioning to completed does not queue duplicate emails', function (): void {
    Mail::fake();

    $inProgress = Project::factory()->create([
        'status' => ProjectStatus::InProgress,
        'progress' => 25,
        'budget' => 50000000,
    ]);
    $alreadyCompleted = Project::factory()->create([
        'status' => ProjectStatus::Completed,
        'progress' => 100,
        'budget' => 80000000,
    ]);

    Mail::fake();

    $inProgress->update([
        'progress' => 60,
        'budget' => 65000000,
    ]);
    $alreadyCompleted->update([
        'progress' => 100,
        'budget' => 85000000,
    ]);

    Mail::assertNothingQueued();
});

test('rendered project status notification includes project details and contains zero em-dashes', function (): void {
    $client = Client::factory()->create([
        'name' => 'Bintang Karya Nusantara',
    ]);
    $project = Project::factory()->for($client)->create([
        'name' => 'Analytics Dashboard Build',
        'status' => ProjectStatus::Completed,
        'progress' => 100,
    ]);

    $mailable = new ProjectStatusNotification($project, 'completed');
    $html = $mailable->render();

    expect($html)
        ->toContain('Analytics Dashboard Build')
        ->toContain('Bintang Karya Nusantara')
        ->toContain('Completed')
        ->not->toContain("\u{2014}");
});

test('app service provider falls back from resend to log mailer when api key is empty', function (): void {
    config([
        'mail.default' => 'resend',
        'services.resend.key' => null,
        'resend.api_key' => null,
    ]);

    (new AppServiceProvider($this->app))->boot();

    expect(config('mail.default'))->toBe('log');

    $project = Project::factory()->create([
        'status' => ProjectStatus::InProgress,
    ]);

    $project->update([
        'status' => ProjectStatus::Completed,
        'progress' => 100,
    ]);

    expect($project->fresh()->status)->toBe(ProjectStatus::Completed);
});
