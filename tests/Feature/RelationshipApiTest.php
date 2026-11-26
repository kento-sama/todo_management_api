<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Modules\Roles\Models\Role;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class RelationshipApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_authorized_admin_can_assign_and_unassign_roles(): void
    {
        $admin = User::where('email', 'admin@example.test')->firstOrFail();
        $target = User::create([
            'name' => 'Target',
            'email' => 'target@example.test',
            'password' => 'password123',
        ]);
        $role = Role::firstOrCreate(['name' => 'editor', 'guard_name' => 'web']);
        Sanctum::actingAs($admin);

        $this->postJson("/api/users/{$target->id}/roles", [
            'roles' => [$role->name],
        ])->assertOk();
        $this->assertTrue($target->fresh()->hasRole('editor'));

        $this->deleteJson("/api/users/{$target->id}/roles", [
            'roles' => [$role->name],
        ])->assertOk();
        $this->assertFalse($target->fresh()->hasRole('editor'));
        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'user-access',
            'event' => 'roles_assigned',
            'subject_id' => $target->id,
            'causer_id' => $admin->id,
        ]);
        $this->assertSame(2, Activity::where('log_name', 'user-access')->count());
    }

    public function test_authorized_admin_can_grant_and_revoke_direct_permissions(): void
    {
        $admin = User::where('email', 'admin@example.test')->firstOrFail();
        $target = User::create([
            'name' => 'Target',
            'email' => 'target@example.test',
            'password' => 'password123',
        ]);
        Sanctum::actingAs($admin);

        $this->postJson("/api/users/{$target->id}/permissions", [
            'permissions' => ['todos.view'],
        ])->assertOk();
        $this->assertTrue($target->fresh()->getDirectPermissions()->contains(
            'name',
            'todos.view',
        ));

        $this->deleteJson("/api/users/{$target->id}/permissions", [
            'permissions' => ['todos.view'],
        ])->assertOk();
        $this->assertFalse($target->fresh()->getDirectPermissions()->contains(
            'name',
            'todos.view',
        ));
    }

    public function test_authorized_admin_can_grant_and_revoke_role_permissions(): void
    {
        $admin = User::where('email', 'admin@example.test')->firstOrFail();
        $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);
        Sanctum::actingAs($admin);

        $this->postJson("/api/roles/{$role->id}/permissions", [
            'permissions' => ['todos.view'],
        ])->assertOk();
        $this->assertTrue($role->fresh()->hasPermissionTo('todos.view'));

        $this->deleteJson("/api/roles/{$role->id}/permissions", [
            'permissions' => ['todos.view'],
        ])->assertOk();
        $this->assertFalse($role->fresh()->hasPermissionTo('todos.view'));
        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'role-access',
            'event' => 'permissions_revoked',
            'subject_id' => $role->id,
            'causer_id' => $admin->id,
        ]);
    }

    public function test_assignment_endpoints_require_assignment_permissions(): void
    {
        $user = User::create([
            'name' => 'Limited',
            'email' => 'limited@example.test',
            'password' => 'password123',
        ]);
        $target = User::create([
            'name' => 'Target',
            'email' => 'target@example.test',
            'password' => 'password123',
        ]);
        $user->givePermissionTo('users.view');
        Sanctum::actingAs($user);

        $this->postJson("/api/users/{$target->id}/roles", [
            'roles' => ['administrator'],
        ])->assertForbidden();
    }
}
