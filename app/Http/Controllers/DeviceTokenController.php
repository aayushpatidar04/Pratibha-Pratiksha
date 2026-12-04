<?php

namespace App\Http\Controllers;

use App\Models\DeviceToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeviceTokenController extends Controller
{
    /**
     * Register (or refresh) the current user's device push token.
     *
     * The user is ALWAYS taken from the authenticated session (web or resident
     * guard) — a client cannot register a token for someone else.
     */
    public function store(Request $request): JsonResponse
    {
        [$guard, $user] = $this->resolveUser($request);

        $validated = $request->validate([
            'token' => 'required|string|max:4096',
            'platform' => 'nullable|string|in:android,ios,web',
            'device_name' => 'nullable|string|max:255',
        ]);

        DeviceToken::updateOrCreate(
            [
                'guard' => $guard,
                'user_id' => $user->id,
                'token' => $validated['token'],
            ],
            [
                'platform' => $validated['platform'] ?? null,
                'device_name' => $validated['device_name'] ?? null,
                'last_used_at' => now(),
            ]
        );

        return response()->json(['ok' => true]);
    }

    /**
     * Remove a device token (e.g. on logout / token rotation).
     */
    public function destroy(Request $request): JsonResponse
    {
        [$guard, $user] = $this->resolveUser($request);

        $validated = $request->validate([
            'token' => 'required|string|max:4096',
        ]);

        DeviceToken::where('guard', $guard)
            ->where('user_id', $user->id)
            ->where('token', $validated['token'])
            ->delete();

        return response()->json(['ok' => true]);
    }

    /**
     * Resolve the authenticated user and its guard (web | resident).
     *
     * @return array{0: string, 1: \Illuminate\Contracts\Auth\Authenticatable}
     */
    private function resolveUser(Request $request): array
    {
        foreach (['web', 'resident'] as $guard) {
            $user = $request->user($guard);

            if ($user) {
                return [$guard, $user];
            }
        }

        abort(401, 'Unauthenticated.');
    }
}