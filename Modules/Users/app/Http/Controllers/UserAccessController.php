<?php

namespace Modules\Users\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserAccessController extends Controller
{
    public function assignRoles(Request $request, User $user)
    {
        $user->assignRole($this->roleNames($request));
        $this->log($request, $user, 'roles_assigned');

        return $this->accessResponse($user);
    }

    public function unassignRoles(Request $request, User $user)
    {
        foreach ($this->roleNames($request) as $role) {
            $user->removeRole($role);
        }
        $this->log($request, $user, 'roles_unassigned');

        return $this->accessResponse($user);
    }

    public function grantPermissions(Request $request, User $user)
    {
        $user->givePermissionTo($this->permissionNames($request));
        $this->log($request, $user, 'permissions_granted');

        return $this->accessResponse($user);
    }

    public function revokePermissions(Request $request, User $user)
    {
        foreach ($this->permissionNames($request) as $permission) {
            $user->revokePermissionTo($permission);
        }
        $this->log($request, $user, 'permissions_revoked');

        return $this->accessResponse($user);
    }

    private function roleNames(Request $request): array
    {
        return $request->validate([
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['required', 'string', 'distinct', Rule::exists('roles', 'name')->where('guard_name', 'web')],
        ])['roles'];
    }

    private function permissionNames(Request $request): array
    {
        return $request->validate([
            'permissions' => ['required', 'array', 'min:1'],
            'permissions.*' => ['required', 'string', 'distinct', Rule::exists('permissions', 'name')->where('guard_name', 'web')],
        ])['permissions'];
    }

    private function accessResponse(User $user): array
    {
        $user->load(['roles', 'permissions']);

        return [
            ...$user->only(['id', 'name', 'email']),
            'roles' => $user->roles->values(),
            'direct_permissions' => $user->getDirectPermissions()->values(),
        ];
    }

    private function log(Request $request, User $user, string $event): void
    {
        activity()->causedBy($request->user())->performedOn($user)
            ->withProperties($request->only(['roles', 'permissions']))
            ->useLog('user-access')
            ->event($event)
            ->log($event);
    }
}
