<?php

declare(strict_types=1);

namespace App\Filament\App\Pages;

use App\Models\User;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Laravel\Sanctum\PersonalAccessToken;

class ApiTokensPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    protected static ?string $navigationLabel = 'API Tokens';

    protected static ?string $title = 'Personal API Tokens';

    protected static ?string $slug = 'api-tokens';

    protected static ?int $navigationSort = 4;

    protected string $view = 'filament.app.pages.api-tokens';

    public string $tokenName = '';

    public bool $allowSyncTrigger = false;

    public ?string $plainTextToken = null;

    public function createToken(): void
    {
        $this->validate([
            'tokenName' => ['required', 'string', 'max:100'],
        ]);

        /** @var User $user */
        $user = auth()->user();
        $abilities = ['read'];
        if ($this->allowSyncTrigger) {
            $abilities[] = 'sync:trigger';
        }

        $newToken = $user->createToken($this->tokenName, $abilities);
        $this->plainTextToken = $newToken->plainTextToken;
        $this->tokenName = '';
        $this->allowSyncTrigger = false;

        Notification::make()->title('API token created. Copy it now — it will not be shown again.')->success()->send();
    }

    public function revokeToken(int $tokenId): void
    {
        /** @var User $user */
        $user = auth()->user();
        $user->tokens()->whereKey($tokenId)->delete();

        Notification::make()->title('API token revoked.')->success()->send();
    }

    /** @return Collection<int, PersonalAccessToken> */
    public function getTokensProperty(): Collection
    {
        /** @var User $user */
        $user = auth()->user();

        return $user->tokens()->latest('id')->get();
    }
}
