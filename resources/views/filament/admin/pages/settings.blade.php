<x-filament-panels::page>
    <form wire:submit="save" class="space-y-6 rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-gray-900">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label class="block text-sm font-medium">Initial Backfill Window (Months)</label>
                <input type="number" wire:model="backfillMonths" min="3" max="60" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-950">
            </div>
            <div>
                <label class="block text-sm font-medium">Hot Tier Sync Interval (Hours)</label>
                <input type="number" wire:model="hotHours" min="1" max="48" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-950">
            </div>
            <div>
                <label class="block text-sm font-medium">Warm Tier Sync Interval (Hours)</label>
                <input type="number" wire:model="warmHours" min="6" max="168" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-950">
            </div>
            <div>
                <label class="block text-sm font-medium">Cold Tier Sync Interval (Hours)</label>
                <input type="number" wire:model="coldHours" min="24" max="720" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-950">
            </div>
        </div>

        <hr class="border-gray-200 dark:border-gray-800">

        <div class="space-y-3">
            <h2 class="text-base font-bold">Optional AI Insights (Off by default)</h2>
            <label class="inline-flex items-center gap-2 text-sm">
                <input type="checkbox" wire:model="aiEnabled">
                <span>Enable AI metric summaries (queued, cached, cost-capped)</span>
            </label>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="block text-sm font-medium">AI Provider</label>
                    <select wire:model="aiProvider" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-950">
                        <option value="null">Disabled (Null Provider)</option>
                        <option value="openai">OpenAI</option>
                        <option value="gemini">Google Gemini</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium">Monthly Cost Cap (USD)</label>
                    <input type="number" step="0.5" wire:model="aiMonthlyBudgetUsd" min="0" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-950">
                </div>
            </div>
        </div>

        <x-filament::button type="submit">Save Settings</x-filament::button>
    </form>
</x-filament-panels::page>
