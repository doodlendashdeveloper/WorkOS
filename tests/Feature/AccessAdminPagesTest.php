<?php

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;

beforeEach(fn () => $this->seed(RolesAndPermissionsSeeder::class));

it('renders the access admin pages for super admin', function (string $url) {
    $user = User::factory()->create();
    $user->assignRole('Super Admin');

    $this->actingAs($user)->get($url)->assertOk();
})->with(['/admin/users', '/admin/users/create', '/admin/roles', '/admin/permissions']);
