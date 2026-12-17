<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Models\GitHubAccount;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;

it('renders the public home page with security headers and SEO metadata', function (): void {
    $response = $this->get('/');

    $response->assertOk()
        ->assertSee('OpenSource Pulse')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Content-Security-Policy');
});

it('renders the login page with GitHub OAuth CTA', function (): void {
    $this->get('/login')
        ->assertOk()
        ->assertSee('Continue with GitHub');
});

it('authenticates a user via faked GitHub OAuth callback and encrypts token at rest', function (): void {
    $socialiteUser = new SocialiteUser;
    $socialiteUser->id = 424242;
    $socialiteUser->nickname = 'octodev';
    $socialiteUser->name = 'Octo Dev';
    $socialiteUser->email = 'octo@example.com';
    $socialiteUser->avatar = 'https://avatars.githubusercontent.com/u/424242';
    $socialiteUser->token = 'gho_super_secret_token_12345';
    $socialiteUser->approvedScopes = ['read:user', 'user:email'];

    Socialite::fake('github', $socialiteUser);

    $response = $this->get('/auth/github/callback');

    $response->assertRedirect('/app');
    $this->assertAuthenticated();

    $user = User::query()->where('email', 'octo@example.com')->firstOrFail();
    expect($user->role)->toBe(UserRole::User);

    $account = GitHubAccount::query()->where('github_user_id', 424242)->firstOrFail();
    expect($account->login)->toBe('octodev')
        ->and($account->access_token)->toBe('gho_super_secret_token_12345')
        ->and($account->toArray())->not->toHaveKey('access_token');

    // Verify raw DB column is encrypted, not plaintext
    $raw = DB::table('github_accounts')->where('id', $account->id)->value('access_token');
    expect($raw)->not->toBe('gho_super_secret_token_12345');
});

it('enforces role-based access on Filament /app, /admin, and Horizon gate', function (): void {
    $regularUser = User::factory()->create(['role' => UserRole::User]);
    $adminUser = User::factory()->admin()->create();

    $this->get('/app')->assertRedirect('/login');
    $this->get('/admin')->assertRedirect('/login');

    $this->actingAs($regularUser)->get('/app')->assertOk();
    $this->actingAs($regularUser)->get('/admin')->assertForbidden();
    expect(Gate::forUser($regularUser)->allows('viewHorizon'))->toBeFalse();

    $this->actingAs($adminUser)->get('/app')->assertOk();
    $this->actingAs($adminUser)->get('/admin')->assertOk();
    expect(Gate::forUser($adminUser)->allows('viewHorizon'))->toBeTrue();
});

it('supports token revocation, personal data export, and account deletion', function (): void {
    $user = User::factory()->create();
    $account = GitHubAccount::factory()->for($user)->create();

    $this->actingAs($user)
        ->post(route('account.revoke-token'))
        ->assertRedirect();

    $account->refresh();
    expect($account->hasActiveToken())->toBeFalse()
        ->and($account->revoked_at)->not->toBeNull();

    $exportResponse = $this->actingAs($user)
        ->post(route('account.export'))
        ->assertOk();

    $exportResponse->assertJsonPath('user.email', $user->email)
        ->assertJsonMissingPath('github_account.access_token');

    $this->actingAs($user)
        ->delete(route('account.destroy'))
        ->assertRedirect('/');

    $this->assertGuest();
    expect(User::withTrashed()->find($user->id)?->deleted_at)->not->toBeNull();
});
