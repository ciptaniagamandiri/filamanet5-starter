<?php

use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

test('super admin can access user management', function () {
    $user = User::factory()->create();

    Permission::create(['name' => 'ViewAny:User', 'guard_name' => 'web']);

    $role = Role::create(['name' => 'super_admin', 'guard_name' => 'web']);

    $role->givePermissionTo('ViewAny:User');

    $user->assignRole('super_admin');

    $this->actingAs($user)
        ->get(UserResource::getUrl())
        ->assertSuccessful();
});

test('plain users cannot access the admin panel', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/admin')
        ->assertForbidden();
});

test('panel users can access dashboard but not user management without permissions', function () {
    $user = User::factory()->create();

    Role::create(['name' => 'panel_user', 'guard_name' => 'web']);

    $user->assignRole('panel_user');

    $this->actingAs($user)
        ->get('/admin')
        ->assertSuccessful();

    $this->actingAs($user)
        ->get(UserResource::getUrl())
        ->assertForbidden();
});
