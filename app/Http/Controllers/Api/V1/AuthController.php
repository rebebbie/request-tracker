<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\LoginRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /**
     * Exchange an email and password for a Sanctum personal access token.
     */
    public function store(LoginRequest $request): JsonResponse
    {
        $user = User::where('email', $request->validated('email'))->first();

        // Same response for every failure so the endpoint doesn't reveal which emails exist.
        if (! $user
            || ! Hash::check($request->validated('password'), $user->password)
            || ! ($user->isAgent() || $user->isRequester())) {
            return response()->json(['message' => __('auth.failed')], 401);
        }

        // sanctum.expiration alone only rejects old tokens; it doesn't fill the
        // expires_at column, so set it here to return a real expiry to the client.
        $minutes = config('sanctum.expiration');
        $token = $user->createToken('api', ['*'], $minutes ? now()->addMinutes((int) $minutes) : null);

        return response()->json([
            'token' => $token->plainTextToken,
            'expires_at' => $token->accessToken->expires_at,
        ], 201);
    }
}
