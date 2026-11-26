<?php

namespace Modules\Permissions\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Modules\Permissions\Models\Permission;

class PermissionsController extends Controller
{
    public function index()
    {
        return Permission::query()->orderBy('name')->get();
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:permissions,name'],
        ]);

        return Permission::create([...$validated, 'guard_name' => 'web']);
    }

    public function show(Permission $permission)
    {
        return $permission;
    }

    public function update(Request $request, Permission $permission)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('permissions', 'name')->ignore($permission)],
        ]);
        $permission->update($validated);

        return $permission->refresh();
    }

    public function destroy(Permission $permission)
    {
        abort_if($permission->roles()->exists(), 422, 'The permission is still granted to a role.');
        abort_if($permission->users()->exists(), 422, 'The permission is still granted directly to a user.');
        $permission->delete();

        return response()->json([], 204);
    }
}
