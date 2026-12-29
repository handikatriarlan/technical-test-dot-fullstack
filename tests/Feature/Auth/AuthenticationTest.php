<?php

use App\Models\User;

test('guests are redirected to login from protected routes', function (string $uri): void {
    $response = $this->get($uri);

    $response->assertRedirect(route('login'));
})->with([
    'dashboard' => '/dashboard',
    'clients index' => '/clients',
    'projects index' => '/projects',
    'clients create' => '/clients/create',
    'projects create' => '/projects/create',
]);

test('login page renders successfully', function (): void {
    $response = $this->get('/login');

    $response->assertOk()
        ->assertSee('Sign in');
});

test('valid credentials authenticate with remember option and redirect to dashboard', function (): void {
    $user = User::factory()->create([
        'email' => 'admin@dot-track.test',
        'password' => 'secret-password',
    ]);

    $response = $this->post('/login', [
        'email' => 'admin@dot-track.test',
        'password' => 'secret-password',
        'remember' => '1',
    ]);

    $this->assertAuthenticatedAs($user);
    $response->assertRedirect(route('dashboard'));
    expect($user->fresh()->remember_token)->not->toBeNull();
});

test('invalid credentials return validation error on email and keep user guest', function (): void {
    User::factory()->create([
        'email' => 'admin@dot-track.test',
        'password' => 'secret-password',
    ]);

    $response = $this->from('/login')->post('/login', [
        'email' => 'admin@dot-track.test',
        'password' => 'wrong-password',
    ]);

    $this->assertGuest();
    $response->assertRedirect('/login')
        ->assertSessionHasErrors([
            'email' => 'These credentials do not match our records.',
        ]);
});

test('empty login submission returns custom required validation messages', function (): void {
    $response = $this->from('/login')->post('/login', [
        'email' => '',
        'password' => '',
    ]);

    $this->assertGuest();
    $response->assertRedirect('/login')
        ->assertSessionHasErrors([
            'email' => 'Please enter your email address.',
            'password' => 'Please enter your password.',
        ]);
});

test('authenticated user can log out and is redirected to login', function (): void {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post('/logout');

    $this->assertGuest();
    $response->assertRedirect(route('login'));
});
