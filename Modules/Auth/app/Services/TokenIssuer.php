<?php

namespace Modules\Auth\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Auth\Models\RefreshToken;

class TokenIssuer
{
    public function issue(User $user): array
    {
        return DB::transaction(function () use ($user) {
            $expiresAt = now()->addMinutes((int) config('sanctum.expiration'));
            $accessToken = $user->createToken('mobile', ['*'], $expiresAt);
            $refreshToken = Str::random(64);
            RefreshToken::create([
                'user_id' => $user->getKey(),
                'personal_access_token_id' => $accessToken->accessToken->getKey(),
                'token_hash' => hash('sha256', $refreshToken),
                'expires_at' => now()->addDays(30),
            ]);

            return [
                'access_token' => $accessToken->plainTextToken,
                'refresh_token' => $refreshToken,
                'expires_at' => $expiresAt->toIso8601String(),
            ];
        });
    }

    public function rotate(string $plainTextToken): ?array
    {
        return DB::transaction(function () use ($plainTextToken) {
            $refreshToken = RefreshToken::query()
                ->where('token_hash', hash('sha256', $plainTextToken))
                ->whereNull('used_at')
                ->where('expires_at', '>', now())
                ->lockForUpdate()
                ->first();
            if (! $refreshToken) {
                return null;
            }
            $refreshToken->update(['used_at' => now()]);
            $refreshToken->user->tokens()
                ->whereKey($refreshToken->personal_access_token_id)
                ->delete();
            $user = $refreshToken->user()->firstOrFail();

            return [...$this->issue($user), 'user' => $this->userPayload($user)];
        });
    }

    public function userPayload(User $user): array
    {
        $user->loadMissing(['roles', 'permissions']);

        return [
            'id' => $user->getKey(),
            'name' => $user->name,
            'email' => $user->email,
            'roles' => $user->roles->map(
                fn ($role) => ['id' => $role->getKey(), 'name' => $role->name]
            )->values(),
            'permissions' => $user->getAllPermissions()->pluck('name')->values(),
            'direct_permissions' => $user->getDirectPermissions()->map(
                fn ($permission) => ['id' => $permission->getKey(), 'name' => $permission->name]
            )->values(),
        ];
    }
}
