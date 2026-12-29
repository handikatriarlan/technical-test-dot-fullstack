<?php

use App\Models\User;

test('root redirects guests to login', function (): void {
    $response = $this->get('/');

    $response->assertRedirect(route('login'));
});

test('root redirects authenticated users to dashboard', function (): void {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get('/');

    $response->assertRedirect(route('dashboard'));
});
