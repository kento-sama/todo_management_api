<?php

namespace Modules\Auth\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Modules\Auth\Services\TokenIssuer;

class AuthController extends Controller
{
    public function __construct(private readonly TokenIssuer $tokens) {}

    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);
        $user = User::create($validated);
        activity()->causedBy($user)->performedOn($user)
            ->event('registered')->log('User registered');

        return response()->json([
            'data' => [
                ...$this->tokens->issue($user),
                'user' => $this->tokens->userPayload($user),
            ],
        ], 201);
    }

    public function login(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);
        $user = User::where('email', $validated['email'])->first();
        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }
        activity()->causedBy($user)->performedOn($user)
            ->event('logged_in')->log('User logged in');

        return response()->json([
            'data' => [
                ...$this->tokens->issue($user),
                'user' => $this->tokens->userPayload($user),
            ],
        ]);
    }

    public function refresh(Request $request)
    {
        $validated = $request->validate([
            'refresh_token' => ['required', 'string'],
        ]);
        $issued = $this->tokens->rotate($validated['refresh_token']);
        if (! $issued) {
            return response()->json(['message' => 'The refresh token is invalid or expired.'], 401);
        }

        activity()->causedBy(User::findOrFail($issued['user']['id']))->event('tokens_refreshed')
            ->log('Access and refresh tokens rotated');

        return response()->json(['data' => $issued]);
    }

    public function me(Request $request)
    {
        return response()->json(['data' => $this->tokens->userPayload($request->user())]);
    }

    public function logout(Request $request)
    {
        $user = $request->user();
        $accessToken = $user->currentAccessToken();
        if ($accessToken) {
            $user->refreshTokens()->where('personal_access_token_id', $accessToken->getKey())->delete();
            $accessToken->delete();
        }
        activity()->causedBy($user)->performedOn($user)
            ->event('logged_out')->log('User logged out');

        return response()->json([], 204);
    }
}
