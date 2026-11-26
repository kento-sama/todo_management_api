<?php

namespace Modules\Users\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UsersController extends Controller
{
    public function index()
    {
        return User::query()->with(['roles', 'permissions'])->latest()->get()
            ->map(fn (User $user) => [
                'id' => $user->getKey(),
                'name' => $user->name,
                'email' => $user->email,
                'roles' => $user->roles->map(
                    fn ($role) => ['id' => $role->getKey(), 'name' => $role->name]
                )->values(),
                'direct_permissions' => $user->getDirectPermissions()->map(
                    fn ($permission) => ['id' => $permission->getKey(), 'name' => $permission->name]
                )->values(),
            ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        return User::create($validated)->fresh();
    }

    public function show(User $user)
    {
        $user->load(['roles', 'permissions']);

        return [
            ...$user->only(['id', 'name', 'email']),
            'roles' => $user->roles->values(),
            'direct_permissions' => $user->getDirectPermissions()->values(),
        ];
    }

    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user)],
            'password' => ['nullable', 'string', 'min:8'],
        ]);
        if (empty($validated['password'])) {
            unset($validated['password']);
        }
        $user->update($validated);

        return $user->fresh();
    }

    public function destroy(Request $request, User $user)
    {
        abort_if($user->is($request->user()), 422, 'You cannot delete your own account.');
        $user->delete();

        return response()->json([], 204);
    }
}
