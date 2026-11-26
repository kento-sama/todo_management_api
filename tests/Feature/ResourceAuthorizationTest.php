<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Modules\Permissions\Models\Permission;
use Modules\Todos\Models\Todo;
use Tests\TestCase;

class ResourceAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_resource_routes_require_authentication(): void
    {
        $this->getJson('/api/todos')->assertUnauthorized();
    }

    public function test_resource_routes_require_matching_permissions(): void
    {
        $user = User::create([
            'name' => 'Limited',
            'email' => 'limited@example.test',
            'password' => 'password123',
        ]);
        Permission::create(['name' => 'todos.view', 'guard_name' => 'web']);
        $user->givePermissionTo('todos.view');
        Sanctum::actingAs($user);

        $todo = Todo::create(['title' => 'Visible']);
        $this->getJson('/api/todos')->assertOk()->assertJsonFragment(['id' => $todo->id]);
        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'todos',
            'event' => 'created',
            'subject_id' => $todo->id,
        ]);
        $this->postJson('/api/todos', ['title' => 'Forbidden'])
            ->assertForbidden();
    }
}
