<x-filament-panels::page>
    <div class="space-y-6">
        @if($plainTextToken)
            <div class="rounded-xl border border-emerald-300 bg-emerald-50 p-4 text-sm text-emerald-900 dark:border-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-200">
                <p class="font-semibold">New Personal Access Token (shown once):</p>
                <pre class="mt-2 overflow-x-auto rounded bg-slate-900 p-2 font-mono text-xs text-white">{{ $plainTextToken }}</pre>
            </div>
        @endif

        <form wire:submit="createToken" class="space-y-4 rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-gray-900">
            <div>
                <label for="tokenName" class="block text-sm font-medium">Token Name</label>
                <input id="tokenName" type="text" wire:model="tokenName" required placeholder="CI Dependency Audit" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-950">
            </div>
            <label class="inline-flex items-center gap-2 text-sm">
                <input type="checkbox" wire:model="allowSyncTrigger">
                <span>Allow triggering manual repository syncs (<code>sync:trigger</code>)</span>
            </label>
            <div>
                <x-filament::button type="submit">Generate Token</x-filament::button>
            </div>
        </form>

        <div class="rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-gray-900">
            <h2 class="text-base font-bold">Active Tokens</h2>
            <div class="mt-4 divide-y divide-gray-200 dark:divide-gray-800">
                @forelse($this->tokens as $token)
                    <div class="flex items-center justify-between py-3 text-sm">
                        <div>
                            <p class="font-semibold">{{ $token->name }}</p>
                            <p class="font-mono text-xs text-gray-500">Abilities: {{ implode(', ', $token->abilities ?? []) }} · Created {{ $token->created_at?->diffForHumans() }}</p>
                        </div>
                        <x-filament::button color="danger" size="sm" wire:click="revokeToken({{ $token->id }})">Revoke</x-filament::button>
                    </div>
                @empty
                    <p class="py-3 text-sm text-gray-500">No API tokens created yet.</p>
                @endforelse
            </div>
        </div>
    </div>
</x-filament-panels::page>
