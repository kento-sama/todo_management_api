<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Modules\Permissions\Models\Permission;
use Modules\Roles\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class AuthorizationSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'todos.view',
            'todos.create',
            'todos.update',
            'todos.delete',
            'users.view',
            'users.create',
            'users.update',
            'users.delete',
            'users.assign_roles',
            'users.assign_permissions',
            'roles.view',
            'roles.create',
            'roles.update',
            'roles.delete',
            'roles.assign_permissions',
            'permissions.view',
            'permissions.create',
            'permissions.update',
            'permissions.delete',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        $admin = Role::firstOrCreate([
            'name' => 'administrator',
            'guard_name' => 'web',
        ]);
        $admin->syncPermissions($permissions);

        $user = User::updateOrCreate(
            ['email' => env('ADMIN_EMAIL', 'admin@example.test')],
            [
                'name' => env('ADMIN_NAME', 'Administrator'),
                'password' => env('ADMIN_PASSWORD', 'change-me-now'),
            ],
        );
        $user->syncRoles([$admin]);
    }
}
