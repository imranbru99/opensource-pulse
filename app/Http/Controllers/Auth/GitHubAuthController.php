<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\GitHubAccount;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\GithubProvider;
use Laravel\Socialite\Two\User as SocialiteUser;
use Throwable;

class GitHubAuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect('/app');
        }

        return view('auth.login');
    }

    public function redirect(Request $request): RedirectResponse
    {
        $scopes = ['read:user', 'user:email'];

        if ($request->boolean('include_private')) {
            $scopes[] = 'repo';
        }

        /** @var GithubProvider $driver */
        $driver = Socialite::driver('github');

        return $driver->scopes($scopes)->redirect();
    }

    public function callback(): RedirectResponse
    {
        try {
            /** @var SocialiteUser $ghUser */
            $ghUser = Socialite::driver('github')->user();
        } catch (Throwable) {
            return redirect()->route('login')
                ->withErrors(['github' => __('pulse.auth.oauth_failed')]);
        }

        $githubId = (int) $ghUser->getId();
        $login = (string) ($ghUser->getNickname() ?: $ghUser->getName() ?: "user-{$githubId}");
        $name = (string) ($ghUser->getName() ?: $login);
        $email = $ghUser->getEmail();
        $avatar = $ghUser->getAvatar();
        $approvedScopes = array_values($ghUser->approvedScopes ?: ['read:user', 'user:email']);

        $user = DB::transaction(function () use ($githubId, $login, $name, $email, $avatar, $ghUser, $approvedScopes): User {
            $existingAccount = GitHubAccount::query()
                ->where('github_user_id', $githubId)
                ->first();

            if ($existingAccount !== null && $existingAccount->user !== null) {
                $user = $existingAccount->user;
                $user->forceFill([
                    'name' => $name,
                    'avatar_url' => $avatar,
                    'email' => $email ?: $user->email,
                ])->save();
            } else {
                $user = $email !== null
                    ? User::query()->where('email', $email)->first()
                    : null;

                if ($user === null) {
                    $user = User::query()->create([
                        'name' => $name,
                        'email' => $email,
                        'avatar_url' => $avatar,
                        'role' => UserRole::User,
                        'email_verified_at' => $email !== null ? now() : null,
                    ]);
                }
            }

            GitHubAccount::query()->updateOrCreate(
                ['github_user_id' => $githubId],
                [
                    'user_id' => $user->id,
                    'login' => $login,
                    'avatar_url' => $avatar,
                    'access_token' => $ghUser->token,
                    'refresh_token' => $ghUser->refreshToken,
                    'token_expires_at' => $ghUser->expiresIn !== null ? now()->addSeconds((int) $ghUser->expiresIn) : null,
                    'scopes' => $approvedScopes,
                    'revoked_at' => null,
                ]
            );

            return $user;
        });

        Auth::login($user, remember: true);
        request()->session()->regenerate();

        return redirect()->intended('/app');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
