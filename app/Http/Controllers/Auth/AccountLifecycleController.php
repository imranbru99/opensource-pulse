<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AccountLifecycleController extends Controller
{
    public function revokeToken(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $user->githubAccount?->revoke();

        return back()->with('status', __('pulse.auth.token_revoked'));
    }

    public function exportData(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $user->load('githubAccount');

        $payload = [
            'exported_at' => now()->toIso8601String(),
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role->value,
                'locale' => $user->locale,
                'theme' => $user->theme,
                'digest_frequency' => $user->digest_frequency,
                'created_at' => $user->created_at?->toIso8601String(),
            ],
            'github_account' => $user->githubAccount ? [
                'github_user_id' => $user->githubAccount->github_user_id,
                'login' => $user->githubAccount->login,
                'scopes' => $user->githubAccount->scopes,
                'connected_at' => $user->githubAccount->created_at?->toIso8601String(),
                'revoked_at' => $user->githubAccount->revoked_at?->toIso8601String(),
            ] : null,
            'api_tokens' => $user->tokens()->get(['id', 'name', 'abilities', 'last_used_at', 'created_at'])->toArray(),
        ];

        return response()->json($payload, 200, [
            'Content-Disposition' => 'attachment; filename="opensource-pulse-export.json"',
        ]);
    }

    public function destroyAccount(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $user->githubAccount?->revoke();
        $user->githubAccount?->delete();
        $user->tokens()->delete();

        Auth::logout();
        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/')->with('status', __('pulse.auth.account_deleted'));
    }
}
