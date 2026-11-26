<?php

namespace Modules\Roles\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Modules\Roles\Models\Role;

class RoleAccessController extends Controller
{
    public function grantPermissions(Request $request, Role $role)
    {
        $permissions = $this->permissionNames($request);
        $role->givePermissionTo($permissions);
        $this->log($request, $role, 'permissions_granted', $permissions);

        return $role->load('permissions');
    }

    public function revokePermissions(Request $request, Role $role)
    {
        $permissions = $this->permissionNames($request);
        foreach ($permissions as $permission) {
            $role->revokePermissionTo($permission);
        }
        $this->log($request, $role, 'permissions_revoked', $permissions);

        return $role->load('permissions');
    }

    private function permissionNames(Request $request): array
    {
        return $request->validate([
            'permissions' => ['required', 'array', 'min:1'],
            'permissions.*' => ['required', 'string', 'distinct', Rule::exists('permissions', 'name')->where('guard_name', 'web')],
        ])['permissions'];
    }

    private function log(Request $request, Role $role, string $event, array $permissions): void
    {
        activity()->causedBy($request->user())->performedOn($role)
            ->withProperties(['permissions' => $permissions])
            ->useLog('role-access')
            ->event($event)
            ->log($event);
    }
}
