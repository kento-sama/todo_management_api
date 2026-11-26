<?php

namespace Modules\Roles\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Modules\Roles\Models\Role;

class RolesController extends Controller
{
    public function index()
    {
        return Role::query()->with('permissions')->orderBy('name')->get();
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:roles,name'],
        ]);

        return Role::create([...$validated, 'guard_name' => 'web'])->load('permissions');
    }

    public function show(Role $role)
    {
        return $role->load('permissions');
    }

    public function update(Request $request, Role $role)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('roles', 'name')->ignore($role)],
        ]);
        $role->update($validated);

        return $role->load('permissions');
    }

    public function destroy(Role $role)
    {
        $role->delete();

        return response()->json([], 204);
    }
}
