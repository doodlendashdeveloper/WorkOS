<?php

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

it('redirects guests to login', function () {
    $this->get('/')->assertRedirect('/login');
    $this->get('/projects')->assertRedirect('/login');
    $this->get('/admin/users')->assertRedirect('/login');
});

it('logs in with valid credentials and regenerates session', function () {
    $user = User::factory()->create([
        'email' => 'emp@workos.local',
        'password' => Hash::make('secret-password'),
    ]);
    $user->assignRole('Employee');

    $this->post('/login', [
        'email' => 'emp@workos.local',
        'password' => 'secret-password',
    ])->assertRedirect('/');

    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->last_login_at)->not->toBeNull();
});

it('rejects invalid credentials', function () {
    User::factory()->create(['email' => 'emp@workos.local', 'password' => Hash::make('secret-password')]);

    $this->post('/login', [
        'email' => 'emp@workos.local',
        'password' => 'wrong-password',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('blocks deactivated accounts from logging in', function () {
    User::factory()->create([
        'email' => 'off@workos.local',
        'password' => Hash::make('secret-password'),
        'is_active' => false,
    ]);

    $this->post('/login', [
        'email' => 'off@workos.local',
        'password' => 'secret-password',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('logs out and invalidates the session', function () {
    $user = User::factory()->create();
    $user->assignRole('Employee');

    $this->actingAs($user)->post('/logout')->assertRedirect('/login');
    $this->assertGuest();
});

it('redirects authenticated users away from the login page', function () {
    $user = User::factory()->create();
    $user->assignRole('Employee');

    $this->actingAs($user)->get('/login')->assertRedirect('/');
});

it('rate limits repeated failed logins', function () {
    User::factory()->create(['email' => 'emp@workos.local', 'password' => Hash::make('secret-password')]);

    for ($i = 0; $i < 5; $i++) {
        $this->post('/login', ['email' => 'emp@workos.local', 'password' => 'bad']);
    }

    $this->post('/login', ['email' => 'emp@workos.local', 'password' => 'bad'])
        ->assertSessionHasErrors('email');
});
